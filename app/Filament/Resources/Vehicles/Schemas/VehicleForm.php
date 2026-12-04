<?php

namespace App\Filament\Resources\Vehicles\Schemas;

use App\Models\Client;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;
use Filament\Schemas\Components\Section;

class VehicleForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->columns(1)
            ->components([
                Section::make('Información del Vehículo')
                    ->description('Asocia la unidad al cliente y registra sus características técnicas')
                    ->columnSpanFull()
                    ->components([
                        // 1. SELECTOR CON BÚSQUEDA Y AUTOCOMPLETADO (DNI + NOMBRE)
                        Select::make('client_id')
                            ->label('Propietario / Cliente')
                            ->relationship('client', 'nombres')
                            ->getOptionLabelFromRecordUsing(fn (Client $record) => "{$record->numero_documento} — {$record->nombres} {$record->apellidos}")
                            ->searchable(['numero_documento', 'nombres', 'apellidos']) // Busca por DNI o Nombres
                            ->preload() // Carga opciones inmediatas
                            ->required()
                            ->columnSpanFull(),

                        // 2. VALIDACIÓN DE PLACA ÚNICA CON MENSAJE AMIGABLE
                        TextInput::make('placa')
                            ->label('Placa Vehicular')
                            ->placeholder('Ej: ABC-123')
                            ->required()
                            ->maxLength(10)
                            // Valida antes de enviar a BD y no da error 500
                            ->unique(table: 'vehicles', column: 'placa', ignoreRecord: true)
                            ->validationMessages([
                                'unique' => 'Esta placa ya se encuentra registrada y pertenece a otro cliente.',
                            ])
                            // Convierte automáticamente a mayúsculas
                            ->extraInputAttributes(['style' => 'text-transform: uppercase'])
                            ->dehydrateStateUsing(fn (?string $state) => strtoupper(trim($state))),

                        TextInput::make('marca')
                            ->label('Marca')
                            ->placeholder('Ej: Toyota, Hyundai, Kia...')
                            ->required()
                            ->maxLength(50),

                        TextInput::make('modelo')
                            ->label('Modelo')
                            ->placeholder('Ej: Corolla, Hilux, Yaris...')
                            ->required()
                            ->maxLength(50),

                        TextInput::make('anio')
                            ->label('Año de Fabricación')
                            ->placeholder('Ej: 2024')
                            ->numeric()
                            ->minValue(1980)
                            ->maxValue((int) date('Y') + 1),

                        TextInput::make('color')
                            ->label('Color')
                            ->placeholder('Ej: Blanco, Gris Plata, Rojo...'),

                        TextInput::make('kilometraje')
                            ->label('Kilometraje Actual (km)')
                            ->placeholder('Ej: 45000')
                            ->numeric()
                            ->suffix('km'),
                    ])
                    ->columns(2),
            ]);
    }
}
