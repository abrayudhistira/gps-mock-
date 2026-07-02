<?php

namespace App\Filament\Resources;

use App\Filament\Resources\AttendanceResource\Pages;
use App\Models\Attendance;
use App\Models\User;
use Dotswan\MapPicker\Fields\Map;
use Filament\Forms;
use Filament\Forms\Components\Card;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Section;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\TimePicker;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Illuminate\Database\Eloquent\SoftDeletingScope;
use Illuminate\Validation\ValidationException;

class AttendanceResource extends Resource
{
    protected static ?string $model = Attendance::class;

    protected static ?string $navigationIcon = 'heroicon-o-calendar-days';
    protected static ?string $navigationLabel = 'Attendances';
    protected static ?string $pluralModelLabel = 'Attendances';
    protected static ?string $modelLabel = 'Attendance';
    protected static ?string $navigationGroup = 'Operational';

    public static function form(Forms\Form $form): Forms\Form
    {
        return $form
            ->schema([
                // MENGGANTI CARD MENJADI SECTION
                Section::make()
                    ->schema([
                        Select::make('user_id')
                            ->label('Pegawai')
                            ->relationship('user', 'name')
                            ->preload()
                            ->required()
                            ->hidden(fn (?Attendance $record) => auth()->user()->hasRole('pegawai')),

                        DatePicker::make('date')
                            ->label('Tanggal')
                            ->required()
                            ->default(now()->toDateString()),

                        Section::make('Clock In')
                            ->schema([
                                TimePicker::make('clock_in')
                                    ->label('Waktu Masuk')
                                    ->seconds(false),

                                Map::make('location_in')
                                    ->label('Lokasi Masuk')
                                    ->columnSpanFull()
                                    // Pindahkan method bawaan Filament ke atas agar Intelephense tidak error
                                    ->afterStateUpdated(function (Forms\Set $set, ?array $state): void {
                                        if ($state !== null) {
                                            $set('latitude_in', $state['lat']);
                                            $set('longitude_in', $state['lng']);
                                        }
                                    })
                                    ->afterStateHydrated(function (?array $state, ?Attendance $record, Forms\Set $set): void {
                                        if ($record !== null && $record->latitude_in !== null && $record->longitude_in !== null) {
                                            $set('location_in', [
                                                'lat' => $record->latitude_in,
                                                'lng' => $record->longitude_in,
                                            ]);
                                        }
                                    })
                                    // Method khusus package ditaruh setelahnya
                                    ->defaultLocation(latitude: -6.200000, longitude: 106.816666)
                                    ->showMarker(true)
                                    ->draggable(false)
                                    ->clickable(false)
                                    ->zoom(15)
                                    ->liveLocation(false, false, 10000)
                                    ->showMyLocationButton(false),

                                TextInput::make('latitude_in')
                                    ->label('Latitude In')
                                    ->hidden()
                                    ->disabled(),

                                TextInput::make('longitude_in')
                                    ->label('Longitude In')
                                    ->hidden()
                                    ->disabled(),
                            ])->columns(1),

                        Section::make('Clock Out')
                            ->schema([
                                TimePicker::make('clock_out')
                                    ->label('Waktu Pulang')
                                    ->seconds(false),

                                Map::make('location_out')
                                    ->label('Lokasi Pulang')
                                    ->columnSpanFull()
                                    // Pindahkan method bawaan Filament ke atas
                                    ->afterStateUpdated(function (Forms\Set $set, ?array $state): void {
                                        if ($state !== null) {
                                            $set('latitude_out', $state['lat']);
                                            $set('longitude_out', $state['lng']);
                                        }
                                    })
                                    ->afterStateHydrated(function (?array $state, ?Attendance $record, Forms\Set $set): void {
                                        if ($record !== null && $record->latitude_out !== null && $record->longitude_out !== null) {
                                            $set('location_out', [
                                                'lat' => $record->latitude_out,
                                                'lng' => $record->longitude_out,
                                            ]);
                                        }
                                    })
                                    // Method khusus package ditaruh setelahnya
                                    ->defaultLocation(latitude: -6.200000, longitude: 106.816666)
                                    ->showMarker(true)
                                    ->draggable(false)
                                    ->clickable(false)
                                    ->zoom(15)
                                    ->liveLocation(false, false, 10000)
                                    ->showMyLocationButton(false),

                                TextInput::make('latitude_out')
                                    ->label('Latitude Out')
                                    ->hidden()
                                    ->disabled(),

                                TextInput::make('longitude_out')
                                    ->label('Longitude Out')
                                    ->hidden()
                                    ->disabled(),
                            ])->columns(1),

                        TextInput::make('status')
                            ->label('Status')
                            ->disabled()
                            ->default('present'),
                    ]),
            ]);
    }

    public static function table(Tables\Table $table): Tables\Table
    {
        return $table
            ->columns([
                TextColumn::make('user.name')->label('Pegawai')->searchable(),
                TextColumn::make('date')->label('Tanggal')->date()->sortable(),
                TextColumn::make('clock_in')->label('Clock In')->time()->sortable(),
                TextColumn::make('clock_out')->label('Clock Out')->time()->sortable(),
                TextColumn::make('status')->label('Status')->sortable(),
                TextColumn::make('latitude_in')->label('Lat In'),
                TextColumn::make('longitude_in')->label('Lng In'),
            ])
            ->filters([
                SelectFilter::make('user_id')
                    ->label('Pegawai')
                    ->relationship('user', 'name'),
                SelectFilter::make('status')
                    ->options([
                        'present' => 'Present',
                        'late' => 'Late',
                    ]),
            ])
            ->defaultSort('date', 'desc');
    }

    public static function getEloquentQuery(): \Illuminate\Database\Eloquent\Builder
    {
        $query = parent::getEloquentQuery();

        if (auth()->check() && auth()->user()->hasRole('pegawai') && !auth()->user()->hasRole('admin')) {
            $query->where('user_id', auth()->id());
        }

        return $query;
    }

    public static function beforeSave(Attendance $record): void
    {
        // Kalkulasi status berdasarkan clock_in
        if ($record->clock_in) {
            $clockInTime = strtotime($record->clock_in);
            $eightAM = strtotime('08:00:00');
            $record->status = $clockInTime > $eightAM ? 'late' : 'present';
        }

        // Validasi clock_out tidak boleh sebelum 17:00
        if ($record->clock_out) {
            $clockOutTime = strtotime($record->clock_out);
            $fivePM = strtotime('17:00:00');
            if ($clockOutTime < $fivePM) {
                throw ValidationException::withMessages([
                    'clock_out' => 'Waktu pulang tidak boleh sebelum 17:00 WIB.',
                ]);
            }
        }
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListAttendances::route('/'),
            'create' => Pages\CreateAttendance::route('/create'),
            'edit' => Pages\EditAttendance::route('/{record}/edit'),
            'view' => Pages\ViewAttendance::route('/{record}'),
        ];
    }
}
