<?php

namespace App\Filament\Tenant\Resources\Education;

use App\Filament\Tenant\Resources\Education\CourseMaterialResource\Pages;
use App\Filament\Tenant\Resources\Education\CourseMaterialResource\RelationManagers;
use App\Models\Tenant\Education\CourseMaterial;
use App\Models\Tenant\Education\Course;
use App\Models\Tenant\Education\CourseIdea;
use App\Models\Tenant\Users\User;
use App\Enums\CourseMaterialType;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class CourseMaterialResource extends Resource
{
    protected static ?string $model = CourseMaterial::class;

    protected static ?string $navigationIcon = 'heroicon-o-document-text';

    protected static ?string $navigationGroup = 'Education Management';
    
    public static function getModelLabel(): string
    {
        return __('filament/education.course_material');
    }

    public static function getPluralModelLabel(): string
    {
        return __('filament/education.course_materials');
    }

    protected static ?string $navigationLabel = null;

    public static function getNavigationLabel(): string
    {
        return __('filament/education.course_materials');
    }

    public static function getNavigationGroup(): string
    {
        return __('filament/education.navigation_group');
    }
    
    protected static ?string $recordTitleAttribute = 'name';

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Select::make('course_id')
                    ->label(__('filament/education.course'))
                    ->options(Course::pluck('name', 'id'))
                    ->required()
                    ->searchable()
                    ->reactive()
                    ->afterStateUpdated(fn (callable $set) => $set('course_idea_id', null)),
                Forms\Components\TextInput::make('name')
                    ->label(__('filament/education.name'))
                    ->required()
                    ->maxLength(255),
                Forms\Components\Select::make('type')
                    ->label(__('filament/education.type'))
                    ->required()
                    ->options([
                        CourseMaterialType::YoutubeVideo->value => __('filament/education.material_youtube'),
                        CourseMaterialType::Pdf->value => __('filament/education.material_pdf'),
                        CourseMaterialType::Audio->value => __('filament/education.material_audio'),
                        CourseMaterialType::Text->value => __('filament/education.material_text'),
                        CourseMaterialType::Image->value => __('filament/education.material_image'),
                    ])
                    ->reactive(),
                Forms\Components\Textarea::make('description')
                    ->label(__('filament/education.description'))
                    ->maxLength(65535)
                    ->columnSpanFull(),
                Forms\Components\Textarea::make('text')
                    ->label(__('filament/education.text'))
                    ->maxLength(65535)
                    ->columnSpanFull()
                    ->visible(fn (callable $get) => $get('type') === CourseMaterialType::Text->value),
                Forms\Components\TextInput::make('duration_in_seconds')
                    ->label(__('filament/education.duration_in_seconds'))
                    ->numeric()
                    ->visible(fn (callable $get) => in_array($get('type'), [
                        CourseMaterialType::YoutubeVideo->value,
                        CourseMaterialType::Audio->value,
                    ])),
                Forms\Components\TextInput::make('number_of_pages')
                    ->label(__('filament/education.number_of_pages'))
                    ->numeric()
                    ->visible(fn (callable $get) => $get('type') === CourseMaterialType::Pdf->value),
                Forms\Components\TextInput::make('external_url')
                    ->label(__('filament/education.external_url'))
                    ->url()
                    ->visible(fn (callable $get) => $get('type') === CourseMaterialType::YoutubeVideo->value),
                Forms\Components\Select::make('user_id')
                    ->label(__('filament/education.created_by'))
                    ->options(User::pluck('name', 'id'))
                    ->required()
                    ->searchable(),
                Forms\Components\Select::make('course_idea_id')
                    ->label(__('filament/education.course_idea'))
                    ->options(function (callable $get) {
                        $courseId = $get('course_id');
                        if (!$courseId) {
                            return [];
                        }
                        return CourseIdea::where('course_id', $courseId)
                            ->pluck('name', 'id')
                            ->toArray();
                    })
                    ->searchable()
                    ->preload(),
                Forms\Components\FileUpload::make('documents')
                    ->label(__('filament/education.documents'))
                    ->directory('documents')
                    ->acceptedFileTypes(['application/pdf'])
                    ->visible(fn (callable $get) => $get('type') === CourseMaterialType::Pdf->value),
                Forms\Components\FileUpload::make('images')
                    ->label(__('filament/education.images'))
                    ->directory('material-images')
                    ->image()
                    ->visible(fn (callable $get) => $get('type') === CourseMaterialType::Image->value),
                Forms\Components\FileUpload::make('Audios')
                    ->label(__('filament/education.audios'))
                    ->directory('audios')
                    ->acceptedFileTypes(['audio/x-wav', 'audio/mpeg', 'audio/ogg', 'audio/wav', 'audio/mpeg3', 'audio/mp3'])
                    ->visible(fn (callable $get) => $get('type') === CourseMaterialType::Audio->value),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('name')
                    ->label(__('filament/education.name'))
                    ->searchable(),
                Tables\Columns\TextColumn::make('type')
                    ->label(__('filament/education.type'))
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        CourseMaterialType::YoutubeVideo->value => 'danger',
                        CourseMaterialType::Pdf->value => 'warning',
                        CourseMaterialType::Audio->value => 'success',
                        CourseMaterialType::Text->value => 'info',
                        CourseMaterialType::Image->value => 'primary',
                        default => 'gray',
                    }),
                Tables\Columns\TextColumn::make('course.name')
                    ->label(__('filament/education.course'))
                    ->searchable()
                    ->sortable(),
                Tables\Columns\TextColumn::make('courseIdea.name')
                    ->label(__('filament/education.course_idea'))
                    ->searchable()
                    ->sortable(),
                Tables\Columns\TextColumn::make('user.name')
                    ->label(__('filament/education.created_by'))
                    ->sortable(),
                Tables\Columns\TextColumn::make('created_at')
                    ->label(__('filament/education.created_at'))
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
                Tables\Columns\TextColumn::make('updated_at')
                    ->label(__('filament/education.updated_at'))
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('course_id')
                    ->label(__('filament/education.course'))
                    ->options(Course::pluck('name', 'id')),
                Tables\Filters\SelectFilter::make('type')
                    ->label(__('filament/education.type'))
                    ->options([
                        CourseMaterialType::YoutubeVideo->value => __('filament/education.material_youtube'),
                        CourseMaterialType::Pdf->value => __('filament/education.material_pdf'),
                        CourseMaterialType::Audio->value => __('filament/education.material_audio'),
                        CourseMaterialType::Text->value => __('filament/education.material_text'),
                        CourseMaterialType::Image->value => __('filament/education.material_image'),
                    ]),
            ])
            ->actions([
                Tables\Actions\ViewAction::make()
                    ->label(__('filament/education.view')),
                Tables\Actions\EditAction::make()
                    ->label(__('filament/education.edit')),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make()
                        ->label(__('filament/education.delete')),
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
            'index' => Pages\ListCourseMaterials::route('/'),
            'create' => Pages\CreateCourseMaterial::route('/create'),
            'view' => Pages\ViewCourseMaterial::route('/{record}'),
            'edit' => Pages\EditCourseMaterial::route('/{record}/edit'),
        ];
    }
}