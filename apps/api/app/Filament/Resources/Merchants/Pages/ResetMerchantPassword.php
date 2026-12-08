<?php

namespace App\Filament\Resources\Merchants\Pages;

use App\Actions\Merchant\ResetMerchantPassword as ResetMerchantPasswordAction;
use App\Filament\Resources\Merchants\MerchantResource;
use App\Models\User;
use Filament\Actions\Action;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\Concerns\InteractsWithRecord;
use Filament\Resources\Pages\Page;
use Filament\Schemas\Components\Actions;
use Filament\Schemas\Components\EmbeddedSchema;
use Filament\Schemas\Components\Form;
use Filament\Schemas\Schema;
use Illuminate\Contracts\Support\Htmlable;

class ResetMerchantPassword extends Page
{
    use InteractsWithRecord;

    protected static string $resource = MerchantResource::class;

    protected static ?string $title = 'Reset Merchant Password';

    protected static ?string $breadcrumb = 'Reset Password';

    /**
     * @var array<string, mixed> | null
     */
    public ?array $data = [];

    public function mount(int|string $record): void
    {
        $this->record = $this->resolveRecord($record);

        $this->form->fill([
            'email' => $this->getRecord()->email,
        ]);
    }

    public static function canAccess(array $parameters = []): bool
    {
        return parent::canAccess($parameters)
            && (auth()->user()?->isAdmin() ?? false);
    }

    public function getHeading(): string|Htmlable|null
    {
        return 'Reset password for '.$this->getRecord()->name;
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('email')
                    ->label('Email')
                    ->email()
                    ->disabled()
                    ->dehydrated(false),

                TextInput::make('password')
                    ->label('New Password')
                    ->password()
                    ->revealable()
                    ->autocomplete('new-password')
                    ->required()
                    ->minLength(8)
                    ->same('password_confirmation'),

                TextInput::make('password_confirmation')
                    ->label('Confirm New Password')
                    ->password()
                    ->revealable()
                    ->autocomplete('new-password')
                    ->required()
                    ->dehydrated(false),
            ])
            ->statePath('data');
    }

    public function content(Schema $schema): Schema
    {
        return $schema
            ->components([
                Form::make([EmbeddedSchema::make('form')])
                    ->id('form')
                    ->livewireSubmitHandler('resetPassword')
                    ->footer([
                        Actions::make([
                            Action::make('resetPassword')
                                ->label('Reset Password')
                                ->submit('resetPassword'),

                            Action::make('cancel')
                                ->label('Cancel')
                                ->color('gray')
                                ->url(MerchantResource::getUrl('index')),
                        ]),
                    ]),
            ]);
    }

    public function resetPassword(): void
    {
        $data = $this->form->getState();

        /** @var User $merchant */
        $merchant = $this->getRecord();

        app(ResetMerchantPasswordAction::class)->execute($merchant, $data['password']);

        Notification::make()
            ->success()
            ->title('Merchant password reset')
            ->send();

        $this->redirect(MerchantResource::getUrl('index'));
    }
}
