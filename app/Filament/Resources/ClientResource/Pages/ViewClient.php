<?php

namespace App\Filament\Resources\ClientResource\Pages;

use App\Filament\Resources\ClientResource;
use App\Services\Platform\UserDeletionService;
use App\Services\Platform\UserSuspensionService;
use App\Services\Sales\SalesRepProvisioningService;
use App\User;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Forms\Components\Checkbox;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ViewRecord;
use Illuminate\Support\Carbon;

/**
 * Ficha del cliente con las acciones de Webnu (antes en /admin/platform/users/{id}).
 * Usa los mismos servicios que el panel antiguo; el borrado pasa siempre por
 * UserDeletionService (copia verificada antes de borrar, regla de CLAUDE.md).
 */
class ViewClient extends ViewRecord
{
    protected static string $resource = ClientResource::class;

    private function client(): User
    {
        /** @var User $record */
        $record = $this->getRecord();

        return $record;
    }

    private function actor(): User
    {
        /** @var User $actor */
        $actor = auth()->user();

        return $actor;
    }

    private function refreshRecord(string $message): void
    {
        $this->record = $this->client()->fresh();
        Notification::make()->title($message)->success()->send();
    }

    protected function getHeaderActions(): array
    {
        $tiers = collect(config('plans.tiers', []))->mapWithKeys(fn ($t, $k) => [$k => $t['label'] ?? $k])->all();

        return [
            Action::make('editPlan')
                ->label('Plan')
                ->icon('heroicon-o-adjustments-horizontal')
                ->fillForm(fn (): array => [
                    'plan' => $this->client()->plan ?: 'free',
                    'tvpik_extra_screens' => (int) $this->client()->tvpik_extra_screens,
                    'manual_plan_key' => $this->client()->manual_plan_key,
                    'manual_plan_until' => $this->client()->manual_plan_until,
                    'manual_plan_note' => $this->client()->manual_plan_note,
                ])
                ->schema([
                    Select::make('plan')->label('Plan guardado')->options($tiers)->required(),
                    TextInput::make('tvpik_extra_screens')->label('Pantallas TVPik extra')->numeric()->minValue(0)->maxValue(100),
                    Select::make('manual_plan_key')->label('Plan manual (cortesía)')->options($tiers)->placeholder('Ninguno'),
                    DatePicker::make('manual_plan_until')->label('Plan manual hasta')->minDate(now()->addDay()),
                    Textarea::make('manual_plan_note')->label('Nota del plan manual')->maxLength(1000),
                ])
                ->action(function (array $data): void {
                    $user = $this->client();
                    $user->plan = $data['plan'];
                    $user->tvpik_extra_screens = (int) ($data['tvpik_extra_screens'] ?? 0);
                    if (empty($data['manual_plan_key'])) {
                        $user->manual_plan_key = null;
                        $user->manual_plan_until = null;
                        $user->manual_plan_note = null;
                    } else {
                        $user->manual_plan_key = $data['manual_plan_key'];
                        $user->manual_plan_until = ! empty($data['manual_plan_until'])
                            ? Carbon::parse($data['manual_plan_until'])->endOfDay()
                            : null;
                        $user->manual_plan_note = $data['manual_plan_note'] ?? null;
                    }
                    $user->save();
                    $this->refreshRecord('Plan y configuración actualizados.');
                }),

            Action::make('impersonate')
                ->label('Entrar como el cliente')
                ->icon('heroicon-o-arrow-right-end-on-rectangle')
                ->color('gray')
                ->visible(fn (): bool => ! session()->has('impersonator_id')
                    && ! $this->client()->isSuperAdmin()
                    && $this->client()->id !== $this->actor()->id)
                ->requiresConfirmation()
                ->action(function () {
                    session()->put('impersonator_id', $this->actor()->id);
                    auth()->loginUsingId($this->client()->id);

                    return redirect()->route('admin.dashboard');
                }),

            ActionGroup::make([
                Action::make('cancelSubscription')
                    ->label('Cancelar suscripción al final del periodo')
                    ->icon('heroicon-o-x-circle')
                    ->color('danger')
                    ->requiresConfirmation()
                    ->visible(function (): bool {
                        $s = $this->client()->primarySubscription();

                        return $s !== null && $s->stripe_status !== 'canceled' && ! $s->onGracePeriod();
                    })
                    ->action(function (): void {
                        $this->client()->primarySubscription()?->cancel();
                        $this->refreshRecord('Suscripción programada para cancelarse al final del periodo.');
                    }),
                Action::make('resumeSubscription')
                    ->label('Reanudar suscripción')
                    ->icon('heroicon-o-arrow-path')
                    ->requiresConfirmation()
                    ->visible(fn (): bool => (bool) $this->client()->primarySubscription()?->onGracePeriod())
                    ->action(function (): void {
                        $this->client()->primarySubscription()?->resume();
                        $this->refreshRecord('Suscripción reanudada.');
                    }),
                Action::make('suspendAccount')
                    ->label('Suspender cuenta')
                    ->icon('heroicon-o-no-symbol')
                    ->color('warning')
                    ->requiresConfirmation()
                    ->visible(fn (): bool => ! $this->client()->isSuspended() && ! $this->client()->isSuperAdmin())
                    ->action(function (UserSuspensionService $suspension): void {
                        $suspension->suspend($this->client(), 'admin', $this->actor());
                        $this->refreshRecord('Cuenta suspendida.');
                    }),
                Action::make('unsuspendAccount')
                    ->label('Reactivar cuenta')
                    ->icon('heroicon-o-check-circle')
                    ->requiresConfirmation()
                    ->visible(fn (): bool => $this->client()->isSuspended())
                    ->action(function (UserSuspensionService $suspension): void {
                        $suspension->unsuspend($this->client());
                        $this->refreshRecord('Cuenta reactivada.');
                    }),
                Action::make('grantSalesRep')
                    ->label('Dar acceso de comercial')
                    ->icon('heroicon-o-briefcase')
                    ->requiresConfirmation()
                    ->visible(fn (): bool => ! $this->client()->hasRole('sales-rep'))
                    ->action(function (SalesRepProvisioningService $provisioning): void {
                        $provisioning->grantSalesRepRole($this->client());
                        $this->refreshRecord('Rol comercial asignado.');
                    }),
                Action::make('revokeSalesRep')
                    ->label('Quitar acceso de comercial')
                    ->icon('heroicon-o-briefcase')
                    ->color('warning')
                    ->requiresConfirmation()
                    ->visible(fn (): bool => $this->client()->hasRole('sales-rep'))
                    ->action(function (): void {
                        $this->client()->removeRole('sales-rep');
                        $this->refreshRecord('Acceso comercial retirado.');
                    }),
                Action::make('grantSuperAdmin')
                    ->label('Hacer superadmin')
                    ->icon('heroicon-o-shield-check')
                    ->color('warning')
                    ->requiresConfirmation()
                    ->modalDescription('Tendrá acceso total a este panel (con 2FA obligatorio).')
                    ->visible(fn (): bool => ! $this->client()->hasRole('super-admin'))
                    ->action(function (): void {
                        $this->client()->assignRole('super-admin');
                        $this->refreshRecord('Rol super-admin asignado.');
                    }),
                Action::make('safeDelete')
                    ->label('Eliminar cuenta (con copia)')
                    ->icon('heroicon-o-trash')
                    ->color('danger')
                    ->visible(fn (): bool => $this->client()->id !== $this->actor()->id)
                    ->modalHeading('Eliminar cuenta')
                    ->modalDescription('Antes de borrar se guarda una copia verificada de la cuenta y de todos sus negocios, cartas y suscripciones. Si la copia falla, no se borra nada.')
                    ->schema([
                        TextInput::make('confirm_email')
                            ->label('Escribe el email del cliente para confirmar')
                            ->required()
                            ->in(fn (): array => [$this->client()->email])
                            ->validationMessages(['in' => 'El email no coincide.']),
                        Checkbox::make('confirm_superadmin')
                            ->label('Confirmo que elimino una cuenta superadmin')
                            ->visible(fn (): bool => $this->client()->isSuperAdmin())
                            ->accepted(fn (): bool => $this->client()->isSuperAdmin()),
                    ])
                    ->action(function (UserDeletionService $deletion) {
                        try {
                            $deletion->delete($this->client(), $this->actor());
                        } catch (\InvalidArgumentException|\RuntimeException $e) {
                            Notification::make()->title('No se ha eliminado')->body($e->getMessage())->danger()->send();

                            return null;
                        }

                        Notification::make()->title('Cuenta eliminada (copia guardada).')->success()->send();

                        return redirect(ClientResource::getUrl('index'));
                    }),
            ])->label('Más acciones')->icon('heroicon-o-ellipsis-vertical')->button(),
        ];
    }
}
