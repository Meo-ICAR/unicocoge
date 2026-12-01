<?php

namespace App\Filament\Resources\SalesInvoices\Tables;

use App\Exceptions\InvalidImportFormatException;
use App\Filament\Actions\QuickExcelExportAction;
use App\Filament\Exports\DynamicGroupExport;
use App\Models\Client;
use App\Models\Clienti;
use App\Models\SalesInvoice;
use App\Services\InvoiceMatchingService;
use App\Services\ReportingQueries;
use App\Services\SalesInvoiceImportService;
use App\Services\SalesInvoiceMatchingService;
use Filament\Actions\Action;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Notifications\Notification;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\Summarizers\Sum;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Enums\RecordActionsPosition;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Grouping\Group;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;
use pxlrbt\FilamentExcel\Actions\Tables\ExportAction;

class SalesInvoicesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->reorderableColumns()
            ->selectable()
            ->paginated([50, 100, 500, 1000])
            ->groups([
                Group::make('customer_name')
                    ->label('Cliente')
                    ->collapsible(),
            ])
            ->columns([
                TextColumn::make('registration_date')
                    ->label('Data Registrazione')
                    ->date('d/m/Y')
                    ->sortable(),
                TextColumn::make('customer_name')
                    ->label('Cliente')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('amount')
                    ->label('Importo Totale')
                    ->money('EUR')
                    ->summarize([
                        Sum::make()
                            ->money('EUR')
                            ->label(''),
                    ])
                    ->sortable(),
                IconColumn::make('closed')
                    ->label('Riconciliato')
                    ->boolean()
                    ->sortable(),
                ToggleColumn::make('is_nopractice')
                    ->label('No Provvigioni')
                    ->afterStateUpdated(function ($record, $state) {
                        $record->update(['closed' => $state]);
                    }),
                TextColumn::make('vat_number')
                    ->label('Partita IVA')
                    ->searchable()
                    ->sortable(),
                IconColumn::make('cancelled')
                    ->label('Annullata')
                    ->boolean(),
                TextColumn::make('document_type')
                    ->label('Tipo Doc.')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('number')
                    ->label('Numero')
                    ->searchable()
                    ->sortable(),
            ])
            ->filters([
                Filter::make('registration_date')
                    ->label('Data Registrazione')
                    ->form([
                        DatePicker::make('registered_from')
                            ->label('Da'),
                        DatePicker::make('registered_until')
                            ->label('A'),
                    ])
                    ->query(function (Builder $query, array $data) {
                        $query
                            ->when(
                                $data['registered_from'],
                                fn ($query, $date) => $query->whereDate('registration_date', '>=', $date)
                            )
                            ->when(
                                $data['registered_until'],
                                fn ($query, $date) => $query->whereDate('registration_date', '<=', $date)
                            );
                    }),
                TernaryFilter::make('closed')
                    ->label('Riconciliato'),
                SelectFilter::make('invoiceable_type')
                    ->label('Associato a')
                    ->options([
                        'all' => 'Tutti',
                        'null' => 'Non associato',
                        'App\Models\Clienti' => 'Istituto',
                        'App\Models\Client' => 'Cliente',
                    ])
                    ->default('all')
                    ->query(function (Builder $query, array $data): Builder {
                        if ($data['value'] === 'all') {
                            return $query;
                        }

                        if ($data['value'] === 'null') {
                            return $query->whereNull('invoiceable_type')->whereNull('invoiceable_id');
                        }

                        return $query
                            ->where('invoiceable_type', $data['value'])
                            ->whereNotNull('invoiceable_id');
                    }),
                TernaryFilter::make('is_nopractice')
                    ->label('Non legato a provvigioni'),
                TernaryFilter::make('cancelled')
                    ->label('Annullate'),
                SelectFilter::make('document_type')
                    ->label('Tipo Documento')
                    ->options(SalesInvoice::distinct('document_type')
                        ->whereNotNull('document_type')
                        ->pluck('document_type', 'document_type')
                        ->toArray()),
            ])
            ->headerActions([
                ExportAction::make()
                    ->exports([
                        DynamicGroupExport::make(),
                    ])
                    ->label('Excel')
                    ->color('success'),
                QuickExcelExportAction::make(),
                Action::make('import_sales_invoices_excel')
                    ->label('Importa Fatture Vendita Excel')
                    ->icon('heroicon-o-document-arrow-up')
                    ->color('success')
                    ->form([
                        FileUpload::make('import_file_excel')
                            ->label('File Excel')
                            ->helperText('Carica un file Excel con i dati delle fatture di vendita')
                            ->acceptedFileTypes(['application/vnd.ms-excel', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'])
                            ->maxSize(10240)  // 10MB
                            ->directory('sales-invoice-imports')
                            ->visibility('private')
                            ->required(),
                    ])
                    ->action(function (array $data) {
                        try {
                            $filePath = storage_path('app/private/'.$data['import_file_excel']);
                            $companyId = Auth::user()->company_id;
                            $filename = basename($data['import_file_excel']);

                            $importService = new SalesInvoiceImportService($filename);
                            $results = $importService->import($filePath, $companyId);

                            Notification::make()
                                ->title('Importazione Excel completata')
                                ->body("Importazione da {$filename} completata. Importate: {$results['imported']}, Aggiornate: {$results['updated']}, Errori: {$results['errors']}")
                                ->success()
                                ->send();
                        } catch (InvalidImportFormatException $e) {
                            Notification::make()
                                ->title('Formato Excel non valido')
                                ->body($e->getMessage())
                                ->warning()
                                ->persistent()
                                ->send();
                        } catch (\Exception $e) {
                            Notification::make()
                                ->title('Errore importazione Excel')
                                ->body('Errore durante importazione: '.$e->getMessage())
                                ->danger()
                                ->send();
                        }
                    }),
                Action::make('associate_sales_invoices')
                    ->label('Riconcilia con proforma')
                    ->icon('heroicon-o-link')
                    ->color('warning')
                    ->action(function () {
                        try {
                            $companyId = Auth::user()->company_id;
                            $matchService = new SalesInvoiceMatchingService;
                            $matchService->setCompanyId($companyId);  // Usa il metodo setter

                            // Esegui il matching per sales invoices con clienti
                            $matchService->matchClientisByVatNumber();

                            // Istituti (via proforma) e clienti (direttamente, dal codice fiscale della pratica)
                            $risultati = app(InvoiceMatchingService::class)->matchVendite();
                            $proformaResults = ['matched_proformas' => $risultati['istituto']['matched_proformas']];
                            $clienteResults = ['matched' => $risultati['cliente']['matched']];

                            Notification::make()
                                ->title('Associazione completata')
                                ->body('Le fatture di vendita sono state associate a mandanti, clienti e proforme. Proforme abbinate: '.$proformaResults['matched_proformas'].'. Provvigioni cliente abbinate: '.$clienteResults['matched'])
                                ->success()
                                ->send();
                        } catch (\Exception $e) {
                            Notification::make()
                                ->title('Errore associazione')
                                ->body($e->getMessage())
                                ->danger()
                                ->send();
                        }
                    }),
                Action::make('process_proformas')
                    ->label('Ricava storico proforma')
                    ->icon('heroicon-o-cog')
                    ->color('info')
                    ->action(function () {
                        try {
                            ReportingQueries::insertMissingProformas('Istituto');

                            \DB::statement("
                                update provvigioni p
                                inner join clientis c on c.name = p.denominazione_riferimento
                                inner join proformas f on f.fornitori_id = c.id
                                set p.proforma_id = f.id
                                where p.tipo = 'Istituto'
                                and p.data_fattura is not null
                                and p.data_fattura = f.sended_at
                                and p.proforma_id is null
                            ");

                            \DB::statement("
                                UPDATE proformas p
                                INNER JOIN clientis c on c.id = p.fornitori_id
                                set emailsubject = concat('Storico #',p.id,' ',c.name,' Totale ',p.compenso) ,
                                emailto = c.email,
                                p.tipo = 'Istituto', p.vat_number = c.piva
                                where stato = 'Pagato' and emailsubject is null
                            ");

                            Notification::make()
                                ->title('Processamento Proforme completato')
                                ->body('Proforme istituto processate con successo')
                                ->success()
                                ->send();
                        } catch (\Exception $e) {
                            Notification::make()
                                ->title('Errore processamento Proforme')
                                ->body('Errore durante il processamento: '.$e->getMessage())
                                ->danger()
                                ->send();
                        }
                    }),
            ])
            ->recordActions([
                Action::make('attach_to_model')
                    ->visible(fn ($record) => is_null($record->invoiceable_id))
                    ->label('Associa')
                    ->icon('heroicon-o-link')
                    ->color('success')
                    ->form(function ($record) {
                        if ((empty($record->vat_number) || $record->is_nopractice)) {
                            // No VAT number - show Client options
                            return [
                                Select::make('action_type')
                                    ->label('Azione')
                                    ->options([
                                        'select_existing' => 'Seleziona Cliente esistente',
                                        'create_new' => 'Crea nuovo Cliente',
                                    ])
                                    ->default('select_existing')
                                    ->reactive(),
                                Select::make('client_id')
                                    ->label('Cliente')
                                    ->options(
                                        Client::orderBy('name')
                                            ->whereNull('vat_number')
                                            ->pluck('name', 'id')
                                    )
                                    ->searchable()
                                    ->required()
                                    ->visible(fn ($get) => $get('action_type') === 'select_existing'),
                            ];
                        } else {
                            // Has VAT number - show Clienti options
                            return [
                                Select::make('action_type')
                                    ->label('Azione')
                                    ->options([
                                        'select_existing' => 'Seleziona Istituto esistente',
                                        'create_new' => 'Crea nuovo Istituto',
                                    ])
                                    ->default('select_existing')
                                    ->reactive(),
                                Select::make('clienti_id')
                                    ->label('Cliente')
                                    ->options(
                                        Clienti::orderBy('name')
                                            ->whereNull('piva')
                                            ->where('is_dummy', false)
                                            ->pluck('name', 'id')
                                    )
                                    ->searchable()
                                    ->required()
                                    ->visible(fn ($get) => $get('action_type') === 'select_existing'),
                            ];
                        }
                    })
                    ->action(function ($record, $data) {
                        try {
                            if (empty($record->vat_number) || $record->is_nopractice) {
                                // No VAT number logic
                                if ($data['action_type'] === 'create_new') {
                                    // Create new Client
                                    $client = Client::create([
                                        'name' => $record->customer_name,
                                        'vat_number' => $record->vat_number,
                                        'is_company' => $record->is_nopractice,
                                        'is_lead' => 0,
                                        'is_client' => 1,
                                        'company_id' => Auth::user()->company_id,
                                    ]);
                                    $record->update([
                                        'invoiceable_type' => 'App\Models\Client',
                                        'invoiceable_id' => $client->id,
                                    ]);
                                } else {
                                    // Attach to existing Client
                                    $record->update([
                                        'invoiceable_type' => 'App\Models\Client',
                                        'invoiceable_id' => $data['client_id'],
                                    ]);
                                }
                            } else {
                                // Has VAT number logic
                                if ($data['action_type'] === 'create_new') {
                                    // Create new Clienti with VAT number
                                    $clienti = Clienti::create([
                                        //   'id' => uuid(),
                                        'name' => $record->customer_name,
                                        'nome' => $record->customer_name,
                                        'piva' => $record->vat_number,
                                        'is_active' => 1,
                                        'company_id' => Auth::user()->company_id,
                                    ]);
                                    $record->update([
                                        'invoiceable_type' => 'App\Models\Clienti',
                                        'invoiceable_id' => $clienti->id,
                                    ]);
                                } else {
                                    // Attach to existing Clienti
                                    $record->update([
                                        'invoiceable_type' => 'App\Models\Clienti',
                                        'invoiceable_id' => $data['clienti_id'],
                                    ]);
                                    Clienti::updateOrCreate([
                                        'id' => $data['clienti_id'],
                                    ], [
                                        'name' => $record->customer_name,
                                        'piva' => $record->vat_number,
                                    ]);
                                }
                            }

                            Notification::make()
                                ->title('Associazione completata')
                                ->body('Fattura associata con successo')
                                ->success()
                                ->send();
                        } catch (\Exception $e) {
                            Notification::make()
                                ->title('Errore associazione')
                                ->body($e->getMessage())
                                ->danger()
                                ->send();
                        }
                    }),
            ], position: RecordActionsPosition::BeforeColumns)
            ->emptyStateActions([
                //  CreateAction::make(),
            ])
            ->defaultSort('registration_date', 'desc');
    }
}
