<?php

namespace App\Filament\Auth;

use Filament\Forms\Form;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Component;
use Filament\Pages\Auth\Login as BaseAuth;

class Login extends BaseAuth
{
    /**
     * Override the form to use nomor_pegawai instead of email.
     */
    public function form(Form $form): Form
    {
        return $form
            ->schema([
                $this->getNomorPegawaiFormComponent(),
                $this->getPasswordFormComponent(),
                $this->getRememberFormComponent(),
            ])
            ->statePath('data');
    }

    protected function getNomorPegawaiFormComponent(): Component
    {
        return TextInput::make('nomor_pegawai')
            ->label('Nomor Pegawai')
            ->required()
            ->autocomplete()
            ->autofocus();
    }

    protected function getCredentialsFromFormData(array $data): array
    {
        return [
            'nomor_pegawai' => $data['nomor_pegawai'],
            'password' => $data['password'],
        ];
    }

    protected function throwFailureValidationException(): never
    {
        throw \Illuminate\Validation\ValidationException::withMessages([
            'data.nomor_pegawai' => __('filament-panels::pages/auth/login.messages.failed'),
        ]);
    }
}
