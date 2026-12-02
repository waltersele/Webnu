<?php

namespace App\Filament\Pages;

use App\Company;
use App\SalesHandoff;
use App\Services\Platform\PlatformSettingsService;
use App\Services\Sales\SalesRepProvisioningService;
use App\User;
use Filament\Actions\Action;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

/** Red comercial de Webnu: comerciales, configuración del cierre y envíos. Antes /admin/platform/comercial. */
class Sales extends Page implements HasTable
{
    use InteractsWithTable;

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-briefcase';

    protected static string|\UnitEnum|null $navigationGroup = 'Webnu';

    protected static ?int $navigationSort = 4;

    protected static ?string $navigationLabel = 'Comercial';

    protected static ?string $title = 'Comercial';

    protected static ?string $slug = 'comercial';

    protected string $view = 'filament.pages.sales';

    public static function canAccess(): bool
    {
        $user = auth()->user();

        return $user instanceof User && $user->isSuperAdmin();
    }

    /** @return array{total: int, month: int} */
    public function metrics(): array
    {
        return [
            'total' => SalesHandoff::count(),
            'month' => SalesHandoff::where('sent_at', '>=', now()->startOfMonth())->count(),
        ];
    }

    public function reps(): Collection
    {
        return User::whereHas('roles', fn ($q) => $q->where('name', 'sales-rep'))->orderBy('name')->get(['id', 'name', 'email', 'created_at'])
            ->map(function (User $rep) {
                $rep->active_visits_count = Company::where('sales_rep_user_id', $rep->id)->whereNull('sales_converted_at')->count();
                $rep->handoffs_count = SalesHandoff::where('sales_rep_user_id', $rep->id)->count();

                return $rep;
            });
    }

    public function table(Table $table): Table
    {
        return $table
            ->heading('Envíos (cierres)')
            ->query(SalesHandoff::query()->with(['salesRep:id,name,email', 'company:id,name,slug']))
            ->defaultSort('sent_at', 'desc')
            ->columns([
                TextColumn::make('sent_at')->label('Fecha')->dateTime('d/m/Y H:i')->sortable(),
                TextColumn::make('salesRep.name')->label('Comercial')->placeholder('—'),
                TextColumn::make('company.name')->label('Restaurante')->placeholder('—'),
                TextColumn::make('prospect_email')->label('Email')->searchable(),
                TextColumn::make('plan_key')->label('Plan'),
                TextColumn::make('trial_days')->label('Días de prueba'),
                TextColumn::make('status')->label('Estado')->badge(),
            ])
            ->filters([
                SelectFilter::make('sales_rep_user_id')->label('Comercial')
                    ->options(fn () => User::whereHas('roles', fn ($q) => $q->where('name', 'sales-rep'))->orderBy('name')->pluck('name', 'id')->all()),
                Filter::make('fechas')
                    ->schema([
                        DatePicker::make('from')->label('Desde'),
                        DatePicker::make('to')->label('Hasta'),
                    ])
                    ->query(fn (Builder $query, array $data) => $query
                        ->when($data['from'] ?? null, fn ($w, $d) => $w->whereDate('sent_at', '>=', $d))
                        ->when($data['to'] ?? null, fn ($w, $d) => $w->whereDate('sent_at', '<=', $d))),
            ]);
    }

    protected function getHeaderActions(): array
    {
        $settings = app(PlatformSettingsService::class);
        $tiers = collect(config('plans.tiers', []))->only($settings->availablePlanKeys())
            ->mapWithKeys(fn ($t, $k) => [$k => $t['label'] ?? $k])->all();

        return [
            Action::make('addRep')
                ->label('Añadir comercial')
                ->icon('heroicon-o-user-plus')
                ->schema([
                    TextInput::make('name')->label('Nombre')->required()->maxLength(255),
                    TextInput::make('email')->label('Email')->email()->required()->maxLength(255),
                    Toggle::make('send_access_email')->label('Enviar email de acceso a /comercial')->default(true),
                ])
                ->action(function (array $data, SalesRepProvisioningService $provisioning): void {
                    try {
                        $user = $provisioning->createOrInvite($data['name'], $data['email'], (bool) $data['send_access_email']);
                    } catch (\Illuminate\Validation\ValidationException $e) {
                        throw $e;
                    } catch (\Throwable $e) {
                        Notification::make()->title('No se pudo enviar el email')
                            ->body('Configura remitente y SMTP en Configuración.')->danger()->send();

                        return;
                    }
                    Notification::make()->title('Comercial listo: ' . $user->email)
                        ->body($data['send_access_email'] ? 'Email de acceso enviado.' : 'Acceso: ' . route('sales.login'))
                        ->success()->send();
                }),
            Action::make('config')
                ->label('Configuración')
                ->icon('heroicon-o-cog-6-tooth')
                ->color('gray')
                ->fillForm(fn (): array => $settings->salesSettingsForForm())
                ->schema([
                    Select::make('sales_handoff_plan_key')->label('Plan al cerrar')->options($tiers)->required(),
                    TextInput::make('sales_handoff_trial_days')->label('Días de prueba')->numeric()->minValue(1)->maxValue(365)->required(),
                    TextInput::make('sales_demo_max_photo_products')->label('Máx. platos con foto en la demo')->numeric()->minValue(1)->maxValue(10)->required(),
                ])
                ->action(function (array $data) use ($settings): void {
                    $settings->updateSales($data);
                    Notification::make()->title('Configuración comercial guardada.')->success()->send();
                }),
            Action::make('exportCsv')
                ->label('Exportar CSV')
                ->icon('heroicon-o-arrow-down-tray')
                ->color('gray')
                ->action(function () {
                    $rows = SalesHandoff::with(['salesRep:id,name', 'company:id,name'])->orderByDesc('sent_at')->get();

                    return response()->streamDownload(function () use ($rows) {
                        $out = fopen('php://output', 'w');
                        fputcsv($out, ['fecha', 'comercial', 'restaurante', 'email', 'plan', 'dias_trial', 'estado']);
                        foreach ($rows as $row) {
                            fputcsv($out, [
                                optional($row->sent_at)->format('Y-m-d H:i'), optional($row->salesRep)->name,
                                optional($row->company)->name, $row->prospect_email, $row->plan_key, $row->trial_days, $row->status,
                            ]);
                        }
                        fclose($out);
                    }, 'sales-handoffs-' . now()->format('Y-m-d') . '.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
                }),
        ];
    }

    public function resendAccessAction(): Action
    {
        return Action::make('resendAccess')
            ->label('Reenviar acceso')
            ->size('sm')
            ->color('gray')
            ->requiresConfirmation()
            ->action(function (array $arguments, SalesRepProvisioningService $provisioning): void {
                $rep = User::findOrFail((int) ($arguments['user'] ?? 0));
                if (! $rep->isSalesRep()) {
                    Notification::make()->title('Este usuario no es comercial.')->danger()->send();

                    return;
                }
                try {
                    $provisioning->sendAccessEmail($rep);
                    Notification::make()->title('Email de acceso enviado a ' . $rep->email)->success()->send();
                } catch (\Throwable $e) {
                    Notification::make()->title('No se pudo enviar el email')->body($e->getMessage())->danger()->send();
                }
            });
    }

    public function revokeRepAction(): Action
    {
        return Action::make('revokeRep')
            ->label('Quitar acceso')
            ->size('sm')
            ->color('danger')
            ->requiresConfirmation()
            ->action(function (array $arguments): void {
                $rep = User::findOrFail((int) ($arguments['user'] ?? 0));
                $rep->removeRole('sales-rep');
                Notification::make()->title('Acceso comercial retirado.')->success()->send();
            });
    }
}
