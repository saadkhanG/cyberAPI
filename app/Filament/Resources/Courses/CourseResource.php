<?php

namespace App\Filament\Resources\Courses;

use App\Filament\Resources\Courses\Pages\CreateCourse;
use App\Filament\Resources\Courses\Pages\EditCourse;
use App\Filament\Resources\Courses\Pages\ListCourses;
use App\Models\Course;
use BackedEnum;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use UnitEnum;

class CourseResource extends Resource
{
    protected static ?string $model = Course::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedAcademicCap;

    protected static string|UnitEnum|null $navigationGroup = 'Courses';

    protected static ?int $navigationSort = 2;

    protected static ?string $navigationLabel = 'Course Creator';

    protected static ?string $recordTitleAttribute = 'name';

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Course details')
                ->columnSpanFull()
                ->columns(2)
                ->schema([
                    TextInput::make('name')
                        ->required()
                        ->maxLength(255),
                    Select::make('course_category_id')
                        ->label('Category')
                        ->relationship('category', 'name')
                        ->searchable()
                        ->preload()
                        ->required(),
                    Textarea::make('description')
                        ->required()
                        ->rows(5)
                        ->maxLength(10000)
                        ->columnSpanFull(),
                    FileUpload::make('image')
                        ->label('Course image')
                        ->image()
                        ->disk('public')
                        ->visibility('public')
                        ->directory('course-images')
                        ->maxSize(5120)
                        ->required()
                        ->columnSpanFull(),
                    Toggle::make('is_published')
                        ->label('Published')
                        ->helperText('Only published courses appear in the mobile app.'),
                ]),

            Section::make('Course video')
                ->description('Upload a file or paste a link. If both are given, the uploaded file is used.')
                ->columnSpanFull()
                ->schema(self::videoFields('course-videos')),

            Section::make('Course outline')
                ->description('Each outline item is a video lesson. Drag to reorder.')
                ->columnSpanFull()
                ->schema([
                    Repeater::make('lessons')
                        ->hiddenLabel()
                        ->relationship()
                        ->orderColumn('sort_order')
                        ->schema([
                            TextInput::make('title')
                                ->required()
                                ->maxLength(255),
                            TextInput::make('duration_minutes')
                                ->label('Duration (minutes)')
                                ->integer()
                                ->minValue(0),
                            Textarea::make('description')
                                ->rows(3)
                                ->maxLength(5000),
                            ...self::videoFields('lesson-videos'),
                        ])
                        ->itemLabel(fn (array $state): ?string => $state['title'] ?? null)
                        ->collapsible()
                        ->minItems(1)
                        ->defaultItems(1)
                        ->addActionLabel('Add lesson'),
                ]),
        ]);
    }

    /** Videos go on the private disk so that only logged-in app users can get a link. */
    private static function videoFields(string $directory): array
    {
        return [
            FileUpload::make('video_path')
                ->label('Video file (MP4, MOV or WebM, up to 500 MB)')
                ->disk('local')
                ->visibility('private')
                ->directory($directory)
                ->acceptedFileTypes(['video/mp4', 'video/quicktime', 'video/webm'])
                ->maxSize(512000)
                ->requiredWithout('video_url'),
            TextInput::make('video_url')
                ->label('Or video link (YouTube, Vimeo, ...)')
                ->url()
                ->maxLength(2048)
                ->requiredWithout('video_path'),
        ];
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                ImageColumn::make('image')->disk('public'),
                TextColumn::make('name')->searchable()->sortable(),
                TextColumn::make('category.name')->label('Category')->sortable(),
                TextColumn::make('lessons_count')->counts('lessons')->label('Lessons'),
                ToggleColumn::make('is_published')->label('Published'),
                TextColumn::make('updated_at')->dateTime()->sortable(),
            ])
            ->defaultSort('updated_at', 'desc')
            ->filters([
                SelectFilter::make('course_category_id')
                    ->label('Category')
                    ->relationship('category', 'name'),
            ])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([DeleteBulkAction::make()]),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListCourses::route('/'),
            'create' => CreateCourse::route('/create'),
            'edit' => EditCourse::route('/{record}/edit'),
        ];
    }
}
