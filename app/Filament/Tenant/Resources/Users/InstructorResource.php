<?php

namespace App\Filament\Tenant\Resources\Users;

use App\Enums\UserType;
use App\Filament\Tenant\Resources\Users\InstructorResources\Pages\CreateInstructor;
use App\Filament\Tenant\Resources\Users\InstructorResources\Pages\EditInstructor;
use App\Filament\Tenant\Resources\Users\InstructorResources\Pages\ListInstructors;
use App\Filament\Tenant\Resources\Users\InstructorResources\Pages\ViewInstructor;
use App\Models\Tenant\Users\User;
use Filament\Forms;
use Filament\Forms\Components\KeyValue;
use Filament\Forms\Components\Section;
use Filament\Forms\Components\SpatieMediaLibraryFileUpload;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Hash;
use Filament\Forms\Components\Select;

class InstructorResource extends Resource
{
    protected static ?string $model = User::class;

    protected static ?string $slug = 'users/instructors';

    protected static ?string $navigationIcon = 'heroicon-o-users';

    protected static ?string $recordTitleAttribute = 'name';

    protected static ?string $navigationGroup = 'Users_Management';

    protected static ?int $navigationSort = 2;

    public static function getNavigationGroup(): ?string
    {
        return __('filament/navigation.users_management');
    }

    public static function getNavigationLabel(): string
    {
        return __('filament/navigation.instructors');
    }

    public static function getPluralModelLabel(): string
    {
        return __('Instructors');
    }

    public static function getModelLabel(): string
    {
        return __('instructor.model_label');
    }

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Section::make(__('filament/common.personal_info'))
                    ->schema([
                        TextInput::make('name')
                            ->label(__('filament/fields.name'))
                            ->required()
                            ->maxLength(255),

                        TextInput::make('email')
                            ->label(__('filament/fields.email'))
                            ->email()
                            ->required()
                            ->maxLength(255)
                            ->unique(ignoreRecord: true),

                        TextInput::make('phone')
                            ->label(__('filament/fields.phone'))
                            ->tel()
                            ->maxLength(255)
                            ->unique(ignoreRecord: true),

                        TextInput::make('password')
                            ->label(__('filament/fields.password'))
                            ->password()
                            ->dehydrateStateUsing(fn ($state) => Hash::make($state))
                            ->dehydrated(fn ($state) => filled($state))
                            ->required(fn (string $context): bool => $context === 'create'),

                        Forms\Components\Hidden::make('type')
                            ->default(UserType::INSTRUCTOR->value),
                    ]),

                Section::make(__('filament/fields.profile_image'))
                    ->schema([
                        SpatieMediaLibraryFileUpload::make('avatar')
                            ->label(__('filament/fields.avatar'))
                            ->collection('avatars')
                            ->disk('tenant')
                            ->image()
                            ->imageEditor()
                            ->circleCropper(),
                    ])
                    ->collapsible(),

                Section::make(__('filament/fields.roles_permissions'))
                    ->schema([
                        Select::make('roles')
                            ->label(__('filament/fields.roles'))
                            ->multiple()
                            ->preload()
                            ->relationship('roles', 'name'),
                    ])
                    ->collapsible(),

                Section::make(__('filament/fields.extra_information'))
                    ->schema([
                        KeyValue::make('extra_info')
                            ->label(__('filament/fields.extra_info'))
                            ->keyLabel(__('filament/fields.extra_info_key'))
                            ->valueLabel(__('filament/fields.extra_info_value'))
                            ->addActionLabel(__('filament/fields.add_extra_info')),
                    ])
                    ->collapsible()
                    ->collapsed(),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                // Changed from SpatieMediaLibraryImageColumn to regular ImageColumn
                ImageColumn::make('avatar')
                    ->label(__('filament/fields.avatar'))
                    ->circular()
                    ->getStateUsing(function (User $record) {
                        return $record->avatar;
                    }),

                TextColumn::make('name')
                    ->label(__('filament/fields.name'))
                    ->searchable()
                    ->sortable(),

                TextColumn::make('email')
                    ->label(__('filament/fields.email'))
                    ->searchable()
                    ->sortable(),

                TextColumn::make('phone')
                    ->label(__('filament/fields.phone'))
                    ->searchable()
                    ->sortable(),

                TextColumn::make('created_at')
                    ->label(__('filament/fields.created_at'))
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('type')
                    ->label(__('filters.type'))
                    ->options([
                        UserType::INSTRUCTOR->value => __('instructor.user_types.instructor'),
                    ])
                    ->default(UserType::INSTRUCTOR->value),
            ])
            ->actions([
                Tables\Actions\EditAction::make()
                    ->label(__('filament/actions.edit')),

                Tables\Actions\ViewAction::make()
                    ->label(__('filament/actions.view')),

                Tables\Actions\DeleteAction::make()
                    ->label(__('filament/actions.delete')),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make(),
                ]),
            ]);
    }

    public static function getRelations(): array
    {
        return [
            //
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListInstructors::route('/'),
            'create' => CreateInstructor::route('/create'),
            'edit' => EditInstructor::route('/{record}/edit'),
            'view' => ViewInstructor::route('/{record}'),
        ];
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()
            ->where('type', UserType::INSTRUCTOR->value);
    }
}
