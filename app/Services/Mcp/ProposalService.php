<?php

namespace App\Services\Mcp;

use App\Company;
use App\McpProposal;
use App\Product;
use App\Section;
use App\Services\AllergenCatalogService;
use App\Services\MenuImportService;
use App\Services\MenuScan\MenuScanResult;
use App\Services\UserPlanService;
use App\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * Borradores del MCP: el asistente propone, una persona acepta o rechaza en el panel.
 * Al aceptar se comprueba que la carta no ha cambiado desde la propuesta (si cambió, no se
 * aplica y queda como «no aplicada» con el motivo).
 */
class ProposalService
{
    private const PRODUCT_FIELDS = ['name', 'description', 'price_unit', 'price_portion', 'enabled'];

    public function propose(Company $company, ?User $by, string $type, string $title, array $payload, ?array $snapshot, ?string $reason): McpProposal
    {
        return McpProposal::create([
            'company_id' => $company->id,
            'proposed_by' => $by?->id,
            'type' => $type,
            'title' => mb_substr($title, 0, 255),
            'reason' => $reason !== null ? mb_substr(trim($reason), 0, 2000) ?: null : null,
            'payload' => $payload,
            'snapshot' => $snapshot,
            'status' => McpProposal::PENDING,
        ]);
    }

    // ---- Construcción de propuestas (validan y hacen la foto del «antes») ----

    /** @param array<string, mixed> $changes */
    public function productUpdate(Company $company, ?User $by, int $productId, array $changes, ?string $reason): McpProposal
    {
        $product = $this->product($company, $productId);
        $clean = [];
        foreach (self::PRODUCT_FIELDS as $field) {
            if (array_key_exists($field, $changes)) {
                $clean[$field] = $this->cleanField($field, $changes[$field]);
            }
        }
        if (array_key_exists('allergens', $changes)) {
            $clean['allergens'] = $this->allergenNames((array) $changes['allergens']);
        }
        if ($clean === []) {
            throw new \InvalidArgumentException('No hay cambios que proponer.');
        }

        return $this->propose($company, $by, 'product_update', 'Cambiar «' . $product->name . '»', [
            'product_id' => $product->id,
            'changes' => $clean,
        ], $this->productSnapshot($product, array_keys($clean)), $reason);
    }

    /** @param array<string, mixed> $data */
    public function productCreate(Company $company, ?User $by, int $sectionId, array $data, ?string $reason): McpProposal
    {
        $section = $this->section($company, $sectionId);
        $name = trim((string) ($data['name'] ?? ''));
        if ($name === '') {
            throw new \InvalidArgumentException('El plato necesita nombre.');
        }

        return $this->propose($company, $by, 'product_create', 'Añadir «' . $name . '» en ' . $section->name, [
            'section_id' => $section->id,
            'product' => [
                'name' => mb_substr($name, 0, 255),
                'description' => $this->cleanField('description', $data['description'] ?? null),
                'price_unit' => $this->cleanField('price_unit', $data['price_unit'] ?? ''),
                'price_portion' => $this->cleanField('price_portion', $data['price_portion'] ?? null),
                'allergens' => $this->allergenNames((array) ($data['allergens'] ?? [])),
            ],
        ], null, $reason);
    }

    /** @param list<array{product_id: int, price_unit?: string, price_portion?: ?string}> $items */
    public function priceChanges(Company $company, ?User $by, array $items, ?string $reason): McpProposal
    {
        $clean = [];
        $snapshot = [];
        foreach (array_slice($items, 0, 200) as $item) {
            $product = $this->product($company, (int) ($item['product_id'] ?? 0));
            $row = ['product_id' => $product->id];
            foreach (['price_unit', 'price_portion'] as $field) {
                if (array_key_exists($field, $item)) {
                    $row[$field] = $this->cleanField($field, $item[$field]);
                }
            }
            if (count($row) === 1) {
                continue;
            }
            $clean[] = $row;
            $snapshot[$product->id] = $this->productSnapshot($product, ['price_unit', 'price_portion']) + ['name' => $product->name];
        }
        if ($clean === []) {
            throw new \InvalidArgumentException('No hay precios que cambiar.');
        }

        return $this->propose($company, $by, 'price_changes', 'Cambiar ' . count($clean) . (count($clean) === 1 ? ' precio' : ' precios'), ['items' => $clean], $snapshot, $reason);
    }

    public function section(Company $company, int $sectionId): Section
    {
        $section = Section::where('company_id', $company->id)->find($sectionId);
        if (! $section) {
            throw new \InvalidArgumentException('Esa sección no es de este negocio.');
        }

        return $section;
    }

    public function sectionChange(Company $company, ?User $by, string $action, ?int $sectionId, ?string $name, ?string $reason): McpProposal
    {
        $name = $name !== null ? mb_substr(trim($name), 0, 255) : null;
        if ($action === 'create') {
            if (! $name) {
                throw new \InvalidArgumentException('La sección necesita nombre.');
            }

            return $this->propose($company, $by, 'section', 'Crear la sección «' . $name . '»', ['action' => 'create', 'name' => $name], null, $reason);
        }
        if (! in_array($action, ['rename', 'enable', 'disable'], true)) {
            throw new \InvalidArgumentException('Acción no válida: create, rename, enable o disable.');
        }
        $section = $this->section($company, (int) $sectionId);
        if ($action === 'rename' && ! $name) {
            throw new \InvalidArgumentException('Falta el nombre nuevo.');
        }
        $title = match ($action) {
            'rename' => 'Renombrar «' . $section->name . '» a «' . $name . '»',
            'enable' => 'Mostrar la sección «' . $section->name . '»',
            default => 'Ocultar la sección «' . $section->name . '»',
        };

        return $this->propose($company, $by, 'section', $title, ['action' => $action, 'section_id' => $section->id, 'name' => $name], [
            'name' => $section->name,
            'enabled' => (bool) $section->enabled,
        ], $reason);
    }

    /** @param array<string, mixed> $menu */
    public function menuCreate(Company $company, ?User $by, array $menu, ?string $reason): McpProposal
    {
        $normalized = MenuScanResult::normalizeMenus([$menu]);
        if ($normalized === []) {
            throw new \InvalidArgumentException('El menú necesita nombre y al menos un plato.');
        }

        return $this->propose($company, $by, 'menu_create', 'Crear el menú «' . $normalized[0]['name'] . '»', ['menu' => $normalized[0]], null, $reason);
    }

    // ---- Revisión ----

    public function reject(McpProposal $proposal, User $reviewer, ?string $note = null): void
    {
        $this->assertPending($proposal);
        $proposal->update([
            'status' => McpProposal::REJECTED,
            'reviewed_by' => $reviewer->id,
            'reviewed_at' => now(),
            'result' => $note ? mb_substr($note, 0, 1000) : null,
        ]);
    }

    /**
     * Aplica la propuesta. Devuelve true si se aplicó; false si la carta cambió, no se pudo
     * o alguien la revisó a la vez (doble clic, panel y chat al mismo tiempo).
     */
    public function approve(McpProposal $proposal, User $reviewer): bool
    {
        $this->assertPending($proposal);
        $company = $proposal->company;

        try {
            $applied = DB::transaction(function () use ($proposal, $company, $reviewer) {
                // Bloquea la fila: una segunda petición espera y ve que ya no está pendiente.
                $locked = McpProposal::query()->whereKey($proposal->id)->lockForUpdate()->first();
                if (! $locked || $locked->status !== McpProposal::PENDING) {
                    return false;
                }

                match ($locked->type) {
                    'product_update' => $this->applyProductUpdate($company, $locked),
                    'product_create' => $this->applyProductCreate($company, $locked),
                    'price_changes' => $this->applyPriceChanges($company, $locked),
                    'section' => $this->applySection($company, $locked),
                    'menu_create' => $this->applyMenuCreate($company, $locked),
                    default => throw new \InvalidArgumentException('Tipo de propuesta desconocido.'),
                };

                $locked->update(['status' => McpProposal::APPLIED, 'reviewed_by' => $reviewer->id, 'reviewed_at' => now(), 'result' => 'Aplicada.']);

                return true;
            });
        } catch (\InvalidArgumentException|\Illuminate\Validation\ValidationException $e) {
            $message = $e instanceof \Illuminate\Validation\ValidationException ? collect($e->errors())->flatten()->first() : $e->getMessage();
            $this->markFailed($proposal, $reviewer, $message);

            return false;
        } catch (\Throwable $e) {
            Log::error('mcp-proposals: error al aplicar', ['id' => $proposal->id, 'error' => $e->getMessage()]);
            $this->markFailed($proposal, $reviewer, 'Error al aplicar. No se ha cambiado nada.');

            return false;
        }

        $proposal->refresh();

        return $applied;
    }

    /** Solo marca como fallida si sigue pendiente: nunca pisa una que otra petición ya aplicó. */
    private function markFailed(McpProposal $proposal, User $reviewer, ?string $message): void
    {
        McpProposal::query()->whereKey($proposal->id)->where('status', McpProposal::PENDING)
            ->update(['status' => McpProposal::FAILED, 'reviewed_by' => $reviewer->id, 'reviewed_at' => now(), 'result' => $message]);
        $proposal->refresh();
    }

    // ---- Aplicar ----

    private function applyProductUpdate(Company $company, McpProposal $proposal): void
    {
        $product = $this->product($company, (int) $proposal->payload['product_id']);
        $changes = $proposal->payload['changes'];
        $this->assertUnchanged($product, (array) $proposal->snapshot);
        $product->fill(array_intersect_key($changes, array_flip(self::PRODUCT_FIELDS)));
        if (isset($changes['price_unit']) && $changes['price_unit'] === '') {
            $product->price_unit = '0,00';
        }
        $product->save();
        if (array_key_exists('allergens', $changes)) {
            $product->allergens()->sync(AllergenCatalogService::matchIdsByNames($changes['allergens']));
        }
    }

    private function applyProductCreate(Company $company, McpProposal $proposal): void
    {
        $section = $this->section($company, (int) $proposal->payload['section_id']);
        if ($company->user) {
            app(UserPlanService::class)->assertCanAddProduct($company->user, $company);
        }
        $data = $proposal->payload['product'];
        $product = Product::create([
            'name' => $data['name'],
            'description' => $data['description'] ?? null,
            'price_unit' => ($data['price_unit'] ?? '') ?: '0,00',
            'price_portion' => $data['price_portion'] ?? null,
            'order' => (int) Product::where('section_id', $section->id)->max('order') + 1,
            'individual_sale' => false,
            'weight_sale' => false,
            'highlight' => false,
            'enabled' => true,
            'section_id' => $section->id,
        ]);
        if (! empty($data['allergens'])) {
            $product->allergens()->sync(AllergenCatalogService::matchIdsByNames($data['allergens']));
        }
    }

    private function applyPriceChanges(Company $company, McpProposal $proposal): void
    {
        foreach ($proposal->payload['items'] as $item) {
            $product = $this->product($company, (int) $item['product_id']);
            $this->assertUnchanged($product, (array) ($proposal->snapshot[$product->id] ?? $proposal->snapshot[(string) $product->id] ?? []));
            foreach (['price_unit', 'price_portion'] as $field) {
                if (array_key_exists($field, $item)) {
                    $product->{$field} = $field === 'price_unit' ? ($item[$field] ?: '0,00') : $item[$field];
                }
            }
            $product->save();
        }
    }

    private function applySection(Company $company, McpProposal $proposal): void
    {
        $p = $proposal->payload;
        if ($p['action'] === 'create') {
            Section::create([
                'name' => $p['name'],
                'order' => (int) Section::where('company_id', $company->id)->max('order') + 1,
                'enabled' => true,
                'company_id' => $company->id,
            ]);

            return;
        }
        $section = $this->section($company, (int) $p['section_id']);
        $before = (array) $proposal->snapshot;
        if ($section->name !== ($before['name'] ?? $section->name) || (bool) $section->enabled !== (bool) ($before['enabled'] ?? $section->enabled)) {
            throw new \InvalidArgumentException('La sección ha cambiado desde la propuesta. Pide al asistente una propuesta nueva.');
        }
        match ($p['action']) {
            'rename' => $section->name = $p['name'],
            'enable' => $section->enabled = true,
            'disable' => $section->enabled = false,
        };
        $section->save();
    }

    private function applyMenuCreate(Company $company, McpProposal $proposal): void
    {
        if ($company->user && ! app(UserPlanService::class)->canCreateMenu($company->user)) {
            throw new \InvalidArgumentException('El plan de este negocio no permite más menús.');
        }
        app(MenuImportService::class)->import($company, ['menus' => [$proposal->payload['menu']]], MenuImportService::MODE_APPEND);
    }

    // ---- Lectura para el panel ----

    /** @return list<array{0: string, 1: ?string, 2: ?string}> */
    public function describe(McpProposal $proposal): array
    {
        $p = $proposal->payload;
        $s = (array) $proposal->snapshot;
        $labels = ['name' => 'Nombre', 'description' => 'Descripción', 'price_unit' => 'Precio', 'price_portion' => 'Precio ración', 'enabled' => 'Visible', 'allergens' => 'Alérgenos'];
        $fmt = fn ($v) => is_bool($v) ? ($v ? 'Sí' : 'No') : (is_array($v) ? (implode(', ', $v) ?: '—') : (($v === null || $v === '') ? '—' : (string) $v));

        return match ($proposal->type) {
            'product_update' => array_map(fn ($f) => [$labels[$f] ?? $f, $fmt($s[$f] ?? null), $fmt($p['changes'][$f])], array_keys($p['changes'])),
            'product_create' => array_values(array_filter([
                ['Plato', null, $p['product']['name']],
                ['Precio', null, $fmt($p['product']['price_unit'] ?? null)],
                ! empty($p['product']['price_portion']) ? ['Precio ración', null, $p['product']['price_portion']] : null,
                ! empty($p['product']['description']) ? ['Descripción', null, $p['product']['description']] : null,
                ! empty($p['product']['allergens']) ? ['Alérgenos', null, $fmt($p['product']['allergens'])] : null,
            ])),
            'price_changes' => array_map(function ($i) use ($s, $fmt) {
                $before = $s[$i['product_id']] ?? $s[(string) $i['product_id']] ?? [];

                return [
                    (string) ($before['name'] ?? ('#' . $i['product_id'])),
                    $fmt($before['price_unit'] ?? null) . (! empty($before['price_portion']) ? ' / ' . $before['price_portion'] : ''),
                    $fmt($i['price_unit'] ?? ($before['price_unit'] ?? null)) . (! empty($i['price_portion']) ? ' / ' . $i['price_portion'] : ''),
                ];
            }, $p['items']),
            'section' => [['Sección', $s['name'] ?? null, match ($p['action']) {
                'create', 'rename' => $p['name'],
                'enable' => 'Visible',
                default => 'Oculta',
            }]],
            'menu_create' => array_merge(
                [['Menú', null, $p['menu']['name'] . ($p['menu']['price'] !== '' ? ' · ' . $p['menu']['price'] . ' €' : '')]],
                array_map(fn ($sec) => [$sec['name'], null, implode(', ', $sec['items'])], $p['menu']['sections'])
            ),
            default => [],
        };
    }

    // ---- Utilidades ----

    private function product(Company $company, int $productId): Product
    {
        $product = Product::whereIn('section_id', Section::where('company_id', $company->id)->select('id'))->find($productId);
        if (! $product) {
            throw new \InvalidArgumentException('Ese plato no es de este negocio (o ya no existe).');
        }

        return $product;
    }

    /** @param list<string> $fields */
    private function productSnapshot(Product $product, array $fields): array
    {
        $snapshot = [];
        foreach ($fields as $field) {
            $snapshot[$field] = $field === 'allergens'
                ? $product->allergens()->pluck('name')->values()->all()
                : ($field === 'enabled' ? (bool) $product->enabled : $product->{$field});
        }

        return $snapshot;
    }

    private function assertUnchanged(Product $product, array $snapshot): void
    {
        $current = $this->productSnapshot($product, array_values(array_diff(array_keys($snapshot), ['name'])) ?: []);
        if (isset($snapshot['name']) && ! isset($current['name'])) {
            $current['name'] = $product->name;
        }
        foreach ($current as $field => $value) {
            $before = $snapshot[$field] ?? null;
            $same = is_array($value) ? (array_values((array) $before) == $value) : ((string) ($before ?? '') === (string) ($value ?? '') || (is_bool($value) && (bool) $before === $value));
            if (! $same) {
                throw new \InvalidArgumentException('«' . $product->name . '» ha cambiado desde la propuesta. Pide al asistente una propuesta nueva.');
            }
        }
    }

    private function cleanField(string $field, mixed $value): mixed
    {
        return match ($field) {
            'enabled' => (bool) $value,
            'price_unit' => $this->price($value) ?? '',
            'price_portion' => $this->price($value),
            'description' => ($value === null || trim((string) $value) === '') ? null : mb_substr(trim((string) $value), 0, 2000),
            default => mb_substr(trim((string) $value), 0, 255),
        };
    }

    /** Precio en formato de la carta («9,50»). Vacío → null. Solo cifras: el asistente no escribe texto libre en precios. */
    private function price(mixed $value): ?string
    {
        $raw = trim(str_replace(['€', 'EUR', ' '], '', (string) $value));
        if ($raw === '') {
            return null;
        }
        if (! preg_match('/^\d{1,5}([.,]\d{1,2})?$/', $raw)) {
            throw new \InvalidArgumentException('Precio no válido: «' . $value . '». Usa un número, p. ej. 12,50.');
        }

        return number_format((float) str_replace(',', '.', $raw), 2, ',', '');
    }

    /** @return list<string> */
    private function allergenNames(array $names): array
    {
        return array_values(array_unique(array_filter(array_map(fn ($n) => trim((string) $n), $names))));
    }

    private function assertPending(McpProposal $proposal): void
    {
        if ($proposal->status !== McpProposal::PENDING) {
            throw new \RuntimeException('Esta propuesta ya está revisada.');
        }
    }
}
