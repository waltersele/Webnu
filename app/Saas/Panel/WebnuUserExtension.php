<?php

namespace App\Saas\Panel;

use App\Filament\RelationManagers\UserCompaniesRelationManager;
use App\Services\Platform\UserBillingPresenter;
use App\Services\Platform\UserDeletionService;
use App\Services\Platform\UserSuspensionService;
use App\Services\Sales\SalesRepProvisioningService;
use App\User;
use Colorful\Saas\Filament\Extensions\ResourceExtension;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Forms\Components\Checkbox;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Infolists\Components\TextEntry;
use Filament\Notifications\Notification;
use Filament\Schemas\Components\Section;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;

/**
 * Lo que Webnu suma a «Usuarios» del núcleo (una sola sección de usuarios):
 * plan y facturación, negocios, suspensión propia, comercial, entrar como el usuario y
 * borrado con copia verificada. Registrada en config/saas.php → panel.extensions.
 */
class WebnuUserExtension extends ResourceExtension
{
    private function presenter(): UserBillingPresenter
    {
        return app(UserBillingPresenter::class);
    }

    /** @return array<string, string> */
    private static function tiers(): array
    {
        return collect(config('plans.tiers', []))->mapWithKeys(fn ($t, $k) => [$k => $t['label'] ?? $k])->all();
    }

    /**
     * Webnu suspende con UserSuspensionService (users.suspended_at) y borra solo con
     * UserDeletionService (copia verificada, regla de CLAUDE.md): sustituye las del núcleo.
     */
    public function hiddenActions(): array
    {
        return ['suspend', 'reactivate', 'scheduleDeletion'];
    }

    /** Columnas del núcleo sobre campos que Webnu no usa (saas_suspended_at, borrado programado). */
    public function hiddenColumns(): array
    {
        return ['saas_suspended_at', 'saas_deletion_scheduled_at'];
    }

    public function hiddenFilters(): array
    {
        return ['suspended'];
    }

    public function modifyQuery(Builder $query): Builder
    {
        return $query->withCount('companies')->with('subscriptions');
    }

    public function tableColumns(): array
    {
        return [
            TextColumn::make('webnu_plan')->label('Plan')->badge()
                ->state(fn (User $record): string => $this->presenter()->effectivePlanLabel($record)),
            TextColumn::make('webnu_billing')->label('Facturación')
                ->state(fn (User $record): string => $this->presenter()->statusLabel($record)),
            TextColumn::make('companies_count')->label('Negocios')->sortable(),
            IconColumn::make('suspended_at')->label('Suspendida')
                ->state(fn (User $record): bool => $record->suspended_at !== null)
                ->boolean()->trueIcon('heroicon-o-no-symbol')->falseIcon('heroicon-o-minus')
                ->trueColor('danger')->falseColor('gray'),
        ];
    }

    public function tableFilters(): array
    {
        return [
            SelectFilter::make('plan')->label('Plan guardado')->options(self::tiers()),
            TernaryFilter::make('webnu_suspended')->label('Suspendida')
                ->queries(
                    true: fn (Builder $query) => $query->whereNotNull('suspended_at'),
                    false: fn (Builder $query) => $query->whereNull('suspended_at'),
                ),
            TernaryFilter::make('webnu_trial')->label('En prueba')
                ->queries(
                    true: fn (Builder $query) => $query->where('trial_ends_at', '>', now()),
                    false: fn (Builder $query) => $query->where(fn ($w) => $w->whereNull('trial_ends_at')->orWhere('trial_ends_at', '<=', now())),
                ),
        ];
    }

    public function formComponents(): array
    {
        $p = $this->presenter();

        return [
            Section::make('Webnu · cuenta')->columns(3)->columnSpanFull()->schema([
                TextEntry::make('webnu_account_status')->label('Estado')
                    ->state(fn (User $record): string => $p->accountStatusLabel($record))
                    ->helperText(fn (User $record): ?string => $p->accountStatusHint($record)),
                TextEntry::make('webnu_roles')->label('Roles')
                    ->state(fn (User $record): string => $record->getRoleNames()->implode(', ') ?: '—'),
                TextEntry::make('webnu_onboarding')->label('Onboarding')
                    ->state(fn (User $record): string => $record->onboarding_completed_at ? 'Completado' : 'Paso ' . (int) $record->onboarding_step),
                TextEntry::make('webnu_menus')->label('Cartas')->columnSpanFull()->html()
                    ->state(fn (User $record): string => $record->companies()->orderBy('id')->get()
                        ->map(fn ($c) => '<a href="' . e($c->publicUrl()) . '" target="_blank" rel="noopener" class="text-primary-600 underline">'
                            . e($c->name) . ' · ' . e($c->publicPath()) . '</a>' . ($c->enabled ? '' : ' <span class="text-gray-500">(no publicada)</span>'))
                        ->implode('<br>') ?: 'Sin cartas'),
            ]),
            Section::make('Webnu · plan y facturación')->columns(3)->columnSpanFull()->schema([
                TextEntry::make('webnu_plan_summary')->label('Plan')
                    ->state(fn (User $record): string => $p->planLabel($record)),
                TextEntry::make('webnu_billing_status')->label('Facturación')
                    ->state(fn (User $record): string => $p->statusLabel($record)),
                TextEntry::make('webnu_mrr')->label('Aporta al MRR')
                    ->state(fn (User $record): string => number_format($p->mrrContributionEur($record), 2, ',', '.') . ' €'),
                TextEntry::make('webnu_trial_ends')->label('Fin de la prueba')
                    ->state(fn (User $record): string => $record->trial_ends_at?->format('d/m/Y') ?? '—'),
                TextEntry::make('webnu_manual_plan')->label('Plan manual')
                    ->state(fn (User $record): string => $record->manual_plan_key
                        ? $record->manual_plan_key . ($record->manual_plan_until ? ' hasta ' . $record->manual_plan_until->format('d/m/Y') : '')
                        : '—')
                    ->helperText(fn (User $record): ?string => $record->manual_plan_note),
                TextEntry::make('webnu_tvpik')->label('Pantallas TVPik extra')
                    ->state(fn (User $record): string => (string) (int) $record->tvpik_extra_screens),
                TextEntry::make('webnu_card')->label('Tarjeta')
                    ->state(fn (User $record): string => $p->cardSummary($record)),
                TextEntry::make('webnu_stripe')->label('Cliente Stripe')
                    ->state(fn (User $record): string => $record->stripe_id ?: '—')
                    ->url(fn (User $record): ?string => $p->stripeCustomerUrl($record), shouldOpenInNewTab: true),
            ]),
        ];
    }

    public function relations(): array
    {
        return [UserCompaniesRelationManager::class];
    }

    public function recordHeaderActions(): array
    {
        $refresh = function (Action $action, User $record, string $message): void {
            $action->getLivewire()->refreshFormData([]);
            Notification::make()->title($message)->success()->send();
        };

        return [
            // Abre la carta pública del usuario (la primera; el resto, en «Webnu · cuenta → Cartas»).
            Action::make('webnuViewMenu')
                ->label('Ver carta')
                ->icon('heroicon-o-arrow-top-right-on-square')
                ->color('gray')
                ->visible(fn (User $record): bool => $record->companies()->exists())
                ->url(fn (User $record): ?string => optional($record->companies()->orderBy('id')->first())->publicUrl(), shouldOpenInNewTab: true),

            Action::make('webnuEditPlan')
                ->label('Plan')
                ->icon('heroicon-o-adjustments-horizontal')
                ->fillForm(fn (User $record): array => [
                    'plan' => $record->plan ?: 'free',
                    'tvpik_extra_screens' => (int) $record->tvpik_extra_screens,
                    'manual_plan_key' => $record->manual_plan_key,
                    'manual_plan_until' => $record->manual_plan_until,
                    'manual_plan_note' => $record->manual_plan_note,
                ])
                ->schema([
                    Select::make('plan')->label('Plan guardado')->options(self::tiers())->required(),
                    TextInput::make('tvpik_extra_screens')->label('Pantallas TVPik extra')->numeric()->minValue(0)->maxValue(100),
                    Select::make('manual_plan_key')->label('Plan manual (cortesía)')->options(self::tiers())->placeholder('Ninguno'),
                    DatePicker::make('manual_plan_until')->label('Plan manual hasta')->minDate(now()->addDay()),
                    Textarea::make('manual_plan_note')->label('Nota del plan manual')->maxLength(1000),
                ])
                ->action(function (array $data, User $record, Action $action) use ($refresh): void {
                    $record->plan = $data['plan'];
                    $record->tvpik_extra_screens = (int) ($data['tvpik_extra_screens'] ?? 0);
                    if (empty($data['manual_plan_key'])) {
                        $record->manual_plan_key = null;
                        $record->manual_plan_until = null;
                        $record->manual_plan_note = null;
                    } else {
                        $record->manual_plan_key = $data['manual_plan_key'];
                        $record->manual_plan_until = ! empty($data['manual_plan_until'])
                            ? Carbon::parse($data['manual_plan_until'])->endOfDay()
                            : null;
                        $record->manual_plan_note = $data['manual_plan_note'] ?? null;
                    }
                    $record->save();
                    $refresh($action, $record, 'Plan y configuración actualizados.');
                }),

            Action::make('webnuImpersonate')
                ->label('Entrar como el usuario')
                ->icon('heroicon-o-arrow-right-end-on-rectangle')
                ->color('gray')
                ->visible(fn (User $record): bool => ! session()->has('impersonator_id')
                    && ! $record->isSuperAdmin()
                    && $record->id !== auth()->id())
                ->requiresConfirmation()
                ->action(function (User $record) {
                    session()->put('impersonator_id', auth()->id());
                    auth()->loginUsingId($record->id);

                    return redirect()->route('admin.dashboard');
                }),

            ActionGroup::make([
                Action::make('webnuCancelSubscription')
                    ->label('Cancelar suscripción al final del periodo')
                    ->icon('heroicon-o-x-circle')->color('danger')->requiresConfirmation()
                    ->visible(function (User $record): bool {
                        $s = $record->primarySubscription();

                        return $s !== null && $s->stripe_status !== 'canceled' && ! $s->onGracePeriod();
                    })
                    ->action(function (User $record, Action $action) use ($refresh): void {
                        $record->primarySubscription()?->cancel();
                        $refresh($action, $record, 'Suscripción programada para cancelarse al final del periodo.');
                    }),
                Action::make('webnuResumeSubscription')
                    ->label('Reanudar suscripción')
                    ->icon('heroicon-o-arrow-path')->requiresConfirmation()
                    ->visible(fn (User $record): bool => (bool) $record->primarySubscription()?->onGracePeriod())
                    ->action(function (User $record, Action $action) use ($refresh): void {
                        $record->primarySubscription()?->resume();
                        $refresh($action, $record, 'Suscripción reanudada.');
                    }),
                Action::make('webnuSuspend')
                    ->label('Suspender cuenta')
                    ->icon('heroicon-o-no-symbol')->color('warning')->requiresConfirmation()
                    ->visible(fn (User $record): bool => ! $record->isSuspended() && ! $record->isSuperAdmin())
                    ->action(function (User $record, Action $action, UserSuspensionService $suspension) use ($refresh): void {
                        $suspension->suspend($record, 'admin', auth()->user());
                        $refresh($action, $record, 'Cuenta suspendida.');
                    }),
                Action::make('webnuUnsuspend')
                    ->label('Reactivar cuenta')
                    ->icon('heroicon-o-check-circle')->requiresConfirmation()
                    ->visible(fn (User $record): bool => $record->isSuspended())
                    ->action(function (User $record, Action $action, UserSuspensionService $suspension) use ($refresh): void {
                        $suspension->unsuspend($record);
                        $refresh($action, $record, 'Cuenta reactivada.');
                    }),
                Action::make('webnuGrantSalesRep')
                    ->label('Dar acceso de comercial')
                    ->icon('heroicon-o-briefcase')->requiresConfirmation()
                    ->visible(fn (User $record): bool => ! $record->hasRole('sales-rep'))
                    ->action(function (User $record, Action $action, SalesRepProvisioningService $provisioning) use ($refresh): void {
                        $provisioning->grantSalesRepRole($record);
                        $refresh($action, $record, 'Rol comercial asignado.');
                    }),
                Action::make('webnuRevokeSalesRep')
                    ->label('Quitar acceso de comercial')
                    ->icon('heroicon-o-briefcase')->color('warning')->requiresConfirmation()
                    ->visible(fn (User $record): bool => $record->hasRole('sales-rep'))
                    ->action(function (User $record, Action $action) use ($refresh): void {
                        $record->removeRole('sales-rep');
                        $refresh($action, $record, 'Acceso comercial retirado.');
                    }),
                Action::make('webnuGrantSuperAdmin')
                    ->label('Hacer superadmin')
                    ->icon('heroicon-o-shield-check')->color('warning')->requiresConfirmation()
                    ->modalDescription('Tendrá acceso total a este panel (con 2FA obligatorio).')
                    ->visible(fn (User $record): bool => ! $record->hasRole('super-admin'))
                    ->action(function (User $record, Action $action) use ($refresh): void {
                        $record->assignRole('super-admin');
                        $refresh($action, $record, 'Rol super-admin asignado.');
                    }),
                Action::make('webnuSafeDelete')
                    ->label('Eliminar cuenta (con copia)')
                    ->icon('heroicon-o-trash')->color('danger')
                    ->visible(fn (User $record): bool => $record->id !== auth()->id())
                    ->modalHeading('Eliminar cuenta')
                    ->modalDescription('Antes de borrar se guarda una copia verificada de la cuenta y de todos sus negocios, cartas y suscripciones. Si la copia falla, no se borra nada.')
                    ->schema(fn (User $record): array => [
                        TextInput::make('confirm_email')
                            ->label('Escribe el email del usuario para confirmar')
                            ->required()
                            ->in([$record->email])
                            ->validationMessages(['in' => 'El email no coincide.']),
                        Checkbox::make('confirm_superadmin')
                            ->label('Confirmo que elimino una cuenta superadmin')
                            ->visible($record->isSuperAdmin())
                            ->accepted($record->isSuperAdmin()),
                    ])
                    ->action(function (User $record, UserDeletionService $deletion) {
                        try {
                            $deletion->delete($record, auth()->user());
                        } catch (\InvalidArgumentException|\RuntimeException $e) {
                            Notification::make()->title('No se ha eliminado')->body($e->getMessage())->danger()->send();

                            return null;
                        }

                        Notification::make()->title('Cuenta eliminada (copia guardada).')->success()->send();

                        return redirect(\Colorful\Saas\Filament\Resources\UserResource::getUrl('index'));
                    }),
            ])->label('Más acciones')->icon('heroicon-o-ellipsis-vertical')->button(),
        ];
    }
}
