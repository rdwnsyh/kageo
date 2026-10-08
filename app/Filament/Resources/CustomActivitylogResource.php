<?php

namespace App\Filament\Resources;

use App\Models\Activity;
use Filament\Facades\Filament;
use Filament\Forms\Components\Actions\Action;
use Filament\Forms\Components\KeyValue;
use Filament\Forms\Components\Placeholder;
use Filament\Forms\Components\Section;
use Filament\Forms\Components\Split;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Form;
use Filament\Tables\Columns\Column;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;
use Rmsramos\Activitylog\ActivitylogPlugin;
use Rmsramos\Activitylog\Helpers\ActivityLogHelper;
use Rmsramos\Activitylog\Resources\ActivitylogResource;
use Rmsramos\Activitylog\Traits\HasCustomActivityResource;

class CustomActivitylogResource extends ActivitylogResource
{
    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Split::make([
                    Section::make([
                        TextInput::make('causer_id')
                            ->afterStateHydrated(function ($component, ?Model $record) {
                                return $component->state($record?->causer?->name ?? '-');
                            })
                            ->label(__('activitylog::forms.fields.causer.label')),

                        TextInput::make('subject_type')
                            ->afterStateHydrated(function ($component, ?Model $record, $state) {
                                /** @var Activity $record */
                                return $state ? $component->state(Str::of($state)->afterLast('\\')->headline().' # '.$record->subject_id) : $component->state('-');
                            })
                            ->label(__('activitylog::forms.fields.subject_type.label')),

                        TextInput::make('ip_address')
                            ->afterStateHydrated(function ($component, ?Model $record) {
                                return $component->state($record?->properties?->get('ip_address') ?? '-');
                            })
                            ->label('IP Address'),

                        TextInput::make('device_name')
                            ->afterStateHydrated(function ($component, ?Model $record) {
                                return $component->state($record?->properties?->get('device_name') ?? '-');
                            })
                            ->label('Device Name'),

                        Textarea::make('description')
                            ->label(__('activitylog::forms.fields.description.label'))
                            ->rows(2)
                            ->columnSpan('full'),
                    ]),
                    Section::make([
                        Placeholder::make('log_name')
                            ->content(function (?Model $record): string {
                                /** @var Activity $record */
                                return $record?->log_name ? ucwords($record->log_name) : '-';
                            })
                            ->label(__('activitylog::forms.fields.log_name.label')),

                        Placeholder::make('event')
                            ->content(function (?Model $record): string {
                                /** @var Activity $record */
                                return static::formatEventName($record?->event);
                            })
                            ->label(__('activitylog::forms.fields.event.label')),

                        Placeholder::make('created_at')
                            ->label(__('activitylog::forms.fields.created_at.label'))
                            ->content(function (?Model $record): string {
                                /** @var Activity $record */
                                if (! $record?->created_at) {
                                    return '-';
                                }

                                $parser = ActivitylogPlugin::get()->getDateParser();

                                return $parser($record->created_at)
                                    ->format(ActivitylogPlugin::get()->getDatetimeFormat());
                            }),
                    ])->grow(false),
                ])->from('md'),

                Section::make(__('activitylog::forms.changes'))
                    ->headerActions([
                        Action::make('restore')
                            ->label(__('activitylog::action.restore'))
                            ->icon('heroicon-o-arrow-uturn-left')
                            ->color('primary')
                            ->action(fn (Activity $record) => self::restoreActivity($record->id))
                            ->visible(function (Activity $record): bool {
                                return ! ActivitylogPlugin::get()->getIsRestoreActionHidden() && $record->properties &&
                                    data_get($record->properties, 'old') !== null &&
                                    $record->subject !== null && $record->event !== 'deleted';
                            })
                            ->authorize(fn () => auth()->user()?->can('restore_activitylog') ?? false)
                            ->requiresConfirmation(),

                        Action::make('edit')
                            ->label(__('activitylog::action.edit'))
                            ->icon('heroicon-o-eye')
                            ->color('info')
                            ->url(fn (Activity $record) => self::customGetResourceUrl($record))
                            ->visible(fn () => ! ActivitylogPlugin::get()->getIsResourceActionHidden())
                            ->authorize(fn (Activity $record) => self::customCanViewResource($record)),

                        Action::make('restore_soft_delete')
                            ->label(__('activitylog::action.restore_soft_delete.label'))
                            ->icon('heroicon-o-arrow-uturn-left')
                            ->color('warning')
                            ->visible(function (Activity $record): bool {
                                return static::canRestoreSubjectFromSoftDelete($record);
                            })
                            ->action(function (Activity $record) {
                                static::restoreSubjectFromSoftDelete($record);
                            })
                            ->authorize(fn () => auth()->user()?->can('restore_activitylog') ?? false)
                            ->requiresConfirmation()
                            ->modalHeading(__('activitylog::action.restore_soft_delete.modal_heading'))
                            ->modalDescription(__('activitylog::action.restore_soft_delete.modal_description')),
                    ])
                    ->columns()
                    ->visible(fn (?Model $record) => $record?->properties?->count() > 0)
                    ->schema(function (?Model $record) {
                        /** @var Activity $record */
                        if (! $record?->properties) {
                            return [];
                        }

                        $properties = $record->properties->except(['attributes', 'old']);
                        $schema = [];

                        if ($properties->count()) {
                            $schema[] = KeyValue::make('properties')
                                ->afterStateHydrated(function (KeyValue $component) use ($properties) {
                                    $component->state(static::flattenArrayForKeyValue($properties->toArray()));
                                })
                                ->label(__('activitylog::forms.fields.properties.label'))
                                ->columnSpan('full')
                                ->disabled();
                        }

                        if ($old = $record->properties->get('old')) {
                            $schema[] = KeyValue::make('old')
                                ->afterStateHydrated(function (KeyValue $component) use ($old) {
                                    $oldArray = is_array($old) ? $old : [];
                                    $component->state(static::flattenArrayForKeyValue($oldArray));
                                })
                                ->label(__('activitylog::forms.fields.old.label'))
                                ->disabled();
                        }

                        if ($attributes = $record->properties->get('attributes')) {
                            $schema[] = KeyValue::make('attributes')
                                ->afterStateHydrated(function (KeyValue $component) use ($attributes) {
                                    $attributesArray = is_array($attributes) ? $attributes : [];
                                    $component->state(static::flattenArrayForKeyValue($attributesArray));
                                })
                                ->label(__('activitylog::forms.fields.attributes.label'))
                                ->disabled();
                        }

                        return $schema;
                    }),
            ])->columns(1);
    }

    private static function flattenArrayForKeyValue(array $data): array
    {
        $flattened = [];

        foreach ($data as $key => $value) {
            if (is_array($value) || is_object($value)) {
                $flattened[$key] = json_encode($value, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE);
            } else {
                $flattened[$key] = $value;
            }
        }

        return $flattened;
    }

    public static function customCanViewResource(Activity $record): bool
    {
        if ($record->subject_type && $record->subject_id) {
            try {
                $model = app($record->subject_type);
                $user = auth()->user();

                if (! $user) {
                    return false;
                }

                if (ActivityLogHelper::classUsesTrait($model, HasCustomActivityResource::class)) {
                    $resourceModel = $model->getFilamentActualResourceModel($record);

                    return $user->can('view', $resourceModel) || $user->can('update', $resourceModel);
                }

                return $record->subject && ($user->can('view', $record->subject) || $user->can('update', $record->subject));
            } catch (\Exception $e) {
                return false;
            }
        }

        return false;
    }

    public static function customGetResourceUrl(Activity $record): string
    {
        if (! $record->subject_type || ! $record->subject_id) {
            return '#';
        }

        try {
            $model = app($record->subject_type);

            $subject = ActivityLogHelper::classUsesTrait($model, HasCustomActivityResource::class)
                ? $model->getFilamentActualResourceModel($record)
                : $record->subject;

            // Subject sudah dihapus: tidak ada halaman detail untuk ditautkan.
            if (! $subject) {
                return '#';
            }

            $resource = Filament::getModelResource($subject);

            if (! $resource) {
                return '#';
            }

            // getUrl() memakai route key (UUID) subject, bukan subject_id.
            foreach (['view', 'edit'] as $page) {
                if ($resource::hasPage($page)) {
                    return $resource::getUrl($page, ['record' => $subject]);
                }
            }

            return $resource::getUrl('index');
        } catch (\Throwable $e) {
            return '#';
        }
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                static::getLogNameColumnComponent(),
                static::getEventColumnComponent(),
                TextColumn::make('description')
                    ->label(__('activitylog::forms.fields.description.label') ?? 'Deskripsi')
                    ->searchable()
                    ->wrap()
                    ->limit(60),
                static::getSubjectTypeColumnComponent(),
                static::getCauserNameColumnComponent(),
                static::getPropertiesColumnComponent(),
                static::getCreatedAtColumnComponent(),
            ])
            ->defaultSort(
                config('filament-activitylog.resources.default_sort_column', 'created_at'),
                config('filament-activitylog.resources.default_sort_direction', 'desc')
            )
            ->filters([
                static::getDateFilterComponent(),
                static::getEventFilterComponent(),
            ]);
    }

    public static function formatEventName(?string $state): string
    {
        if (! $state) {
            return '-';
        }

        return match ($state) {
            'login' => 'Login',
            'logout' => 'Logout',
            'register' => 'Register',
            'verified' => 'Verified',
            'created' => 'Created',
            'updated' => 'Updated',
            'deleted' => 'Deleted',
            'restored' => 'Restored',
            default => ucwords(str_replace('_', ' ', $state)),
        };
    }

    public static function getEventColumnComponent(): Column
    {
        return TextColumn::make('event')
            ->label(__('activitylog::tables.columns.event.label'))
            ->formatStateUsing(fn ($state) => static::formatEventName($state))
            ->badge()
            ->color(fn (?string $state): string => match ($state) {
                'draft' => 'gray',
                'updated' => 'warning',
                'created' => 'success',
                'deleted' => 'danger',
                'restored' => 'info',
                'login' => 'success',
                'register' => 'info',
                'verified' => 'success',
                'logout' => 'gray',
                default => 'primary',
            })
            ->searchable()
            ->sortable();
    }

    public static function getEventFilterComponent(): SelectFilter
    {
        return SelectFilter::make('event')
            ->label(__('activitylog::tables.filters.event.label'))
            ->options(function () {
                return static::getModel()::distinct()
                    ->whereNotNull('event')
                    ->pluck('event', 'event')
                    ->mapWithKeys(fn ($value, $key) => [$key => static::formatEventName($value)])
                    ->toArray();
            });
    }
}
