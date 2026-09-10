<?php

namespace App\Filament\Resources;

use App\Models\DataKoleksi;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use App\Filament\Resources\PenetapanNupBmnResource\Pages;

/**
 * Resource khusus untuk role Admin BMN.
 * Menampilkan daftar koleksi yang sudah selesai (workflow_status = selesai)
 * dengan kemampuan mengisi / mengedit field nup_bmn.
 */
class PenetapanNupBmnResource extends Resource
{
    protected static ?string $model = DataKoleksi::class;

    protected static ?string $modelLabel = 'Penetapan NUP BMN';

    protected static ?string $navigationIcon = 'heroicon-o-document-text';

    protected static ?string $navigationLabel = 'Penetapan NUP BMN';

    protected static ?string $navigationGroup = 'BMN';

    protected static ?string $pluralModelLabel = 'Penetapan NUP BMN';

    protected static ?string $slug = 'penetapan-nup-bmn';

    protected static ?int $navigationSort = 1;

    public static function getNavigationBadge(): ?string
    {
        $count = DataKoleksi::where('workflow_status', DataKoleksi::WORKFLOW_SELESAI)
            ->whereNotNull('no_registrasi')
            ->where(function ($query) {
                $query->whereNull('nup_bmn')->orWhere('nup_bmn', '');
            })
            ->count();

        return $count > 0 ? (string) $count : null;
    }

    public static function getNavigationBadgeColor(): ?string
    {
        return 'warning';
    }

    public static function canViewAny(): bool
    {
        $user = auth()->user();
        if (! $user) {
            return false;
        }

        return $user->isAdminBmn()
            || $user->isSuperAdmin()
            || $user->hasRole('Administrator')
            || $user->can('view_penetapan_nup_bmn')
            || $user->can('view_penetapan::nup::bmn')
            || $user->can('view_any_penetapan::nup::bmn');
    }

    public static function canView($record): bool
    {
        return static::canViewAny();
    }

    public static function canCreate(): bool
    {
        return false; // Admin BMN tidak bisa membuat data baru
    }

    public static function canEdit($record): bool
    {
        $user = auth()->user();
        if (! $user) {
            return false;
        }

        return $user->isAdminBmn()
            || $user->isSuperAdmin()
            || $user->hasRole('Administrator')
            || $user->can('update_penetapan_nup_bmn')
            || $user->can('update_penetapan::nup::bmn')
            || static::canViewAny();
    }

    public static function canDelete($record): bool
    {
        return false; // Admin BMN tidak bisa hapus
    }

    public static function canDeleteAny(): bool
    {
        return false;
    }

    public static function form(Form $form): Form
    {
        return DataKoleksiResource::form($form);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextInputColumn::make('nup_bmn')
                    ->label('NUP BMN')
                    ->placeholder('Isi NUP di sini...')
                    ->searchable()
                    ->sortable()
                    ->rules(['nullable', 'string', 'max:50'])
                    ->afterStateUpdated(function ($record, $state, $livewire) {
                        \Filament\Notifications\Notification::make()
                            ->success()
                            ->title('NUP BMN Berhasil Diperbarui')
                            ->body("Data: {$record->nama_koleksi} | NUP BMN: {$state}")
                            ->send();

                        if (method_exists($livewire, 'resetTable')) {
                            $livewire->resetTable();
                        }
                    }),
                Tables\Columns\TextColumn::make('kategori_bmn')
                    ->label('Nomor Kategori BMN')
                    ->searchable()
                    ->sortable(),
                Tables\Columns\TextColumn::make('no_registrasi')
                    ->label('Nomor Registrasi')
                    ->searchable()
                    ->sortable(),
                Tables\Columns\TextColumn::make('no_inventaris')
                    ->label('Nomor Inventaris')
                    ->searchable()
                    ->sortable(),
                Tables\Columns\TextColumn::make('nama_koleksi')
                    ->label('Nama Koleksi')
                    ->searchable()
                    ->limit(50),
                Tables\Columns\TextColumn::make('kelompok_koleksi.name')
                    ->label('Kelompok Koleksi')
                    ->sortable(),
                Tables\Columns\TextColumn::make('jenis_koleksi.nama_jenis_koleksi')
                    ->label('Jenis Koleksi')
                    ->sortable(),
                Tables\Columns\TextColumn::make('updated_at')
                    ->label('Terakhir Diperbarui')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            // Hanya tampilkan koleksi yang sudah selesai proses registrasi
            ->modifyQueryUsing(fn ($query) =>
                $query->where('workflow_status', DataKoleksi::WORKFLOW_SELESAI)
                      ->whereNotNull('no_registrasi')
                      ->with(['kelompok_koleksi:id,name', 'jenis_koleksi:id,nama_jenis_koleksi'])
            )
            ->defaultSort('no_registrasi', 'asc')
            ->filters([
                Tables\Filters\SelectFilter::make('kategori_bmn')
                    ->label('Kategori BMN')
                    ->options(fn () =>
                        DataKoleksi::whereNotNull('kategori_bmn')
                            ->distinct()
                            ->pluck('kategori_bmn', 'kategori_bmn')
                            ->toArray()
                    ),
            ])
            ->actions([
                Tables\Actions\ViewAction::make(),
                \App\Filament\Actions\WorkflowTimelineAction::table(),
            ])
            ->recordAction('view')
            ->bulkActions([])
            ->emptyStateHeading('Belum ada koleksi yang selesai diregistrasi')
            ->emptyStateDescription('Koleksi akan muncul di sini setelah Registrar menyetujui data.');
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListPenetapanNupBmn::route('/'),
            'view'  => Pages\ViewPenetapanNupBmn::route('/{record}'),
        ];
    }
}
