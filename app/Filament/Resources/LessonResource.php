<?php

namespace App\Filament\Resources;

use App\Filament\Resources\LessonResource\Pages;
use App\Filament\Resources\LessonResource\RelationManagers\ModulesRelationManager;
use App\Filament\Resources\LessonEnrollmentResource;
use App\Filament\Resources\LessonQuestionResource;
use App\Filament\Resources\QuizResultResource;
use App\Models\Lesson;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Notifications\Notification as AdminNotification;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Str;

class LessonResource extends Resource
{
    protected static ?string $model = Lesson::class;

    protected static ?string $navigationIcon = 'heroicon-o-academic-cap';

    protected static ?string $navigationGroup = 'Lesson Management';

    protected static ?int $navigationSort = 1;

    protected static ?string $modelLabel = 'Lesson';

    protected static ?string $pluralModelLabel = 'Lessons';

    public static function getNavigationLabel(): string
    {
        return auth()->user()?->role === 'instructor'
            ? 'My Lessons'
            : 'Lessons';
    }

    public static function shouldRegisterNavigation(): bool
    {
        return auth()->user()?->role === 'admin';
    }

    public static function canViewAny(): bool
    {
        return in_array(
            auth()->user()?->role,
            ['admin', 'instructor'],
            true
        );
    }

    public static function canCreate(): bool
    {
        return auth()->user()?->role === 'admin';
    }

    public static function canEdit($record): bool
    {
        return auth()->user()?->role === 'admin';
    }

    public static function canDelete($record): bool
    {
        return auth()->user()?->role === 'admin';
    }

    public static function form(Form $form): Form
    {
        return $form
            ->schema([

                Forms\Components\Section::make('Course Information')
                    ->description('Basic information shown on the public lesson page.')
                    ->schema([

                        Forms\Components\TextInput::make('title')
                            ->label('Course Title')
                            ->placeholder('Example: Nguvu ya Maombi Katika Maisha ya Mkristo')
                            ->required()
                            ->maxLength(255)
                            ->live(onBlur: true)
                            ->afterStateUpdated(function ($state, Forms\Set $set) {
                                if ($state) {
                                    $set('slug', Str::slug($state));
                                }
                            }),

                        Forms\Components\TextInput::make('slug')
                            ->label('URL Slug')
                            ->placeholder('nguvu-ya-maombi-katika-maisha-ya-mkristo')
                            ->required()
                            ->maxLength(255)
                            ->unique(
                                table: 'lessons',
                                column: 'slug',
                                ignoreRecord: true
                            )
                            ->helperText('Example public URL: /lessons/nguvu-ya-maombi-katika-maisha-ya-mkristo'),

                        Forms\Components\Select::make('lead_instructor_id')
                            ->label('Lead Instructor')
                            ->relationship(
                                name: 'leadInstructor',
                                titleAttribute: 'name',
                                modifyQueryUsing: fn (Builder $query) =>
                                    $query->where(
                                        'role',
                                        'instructor'
                                    )
                            )
                            ->searchable()
                            ->preload()
                            ->nullable()
                            ->placeholder('Select lead instructor')
                            ->helperText(
                                'The lead instructor supervises the follow-up team for this course.'
                            ),

                        Forms\Components\Toggle::make('lead_can_receive_students')
                            ->label('Lead Instructor Can Receive Students')
                            ->default(false)
                            ->onColor('success')
                            ->helperText(
                                'When enabled, the lead instructor is included in automatic student assignment.'
                            ),

                        Forms\Components\Select::make('followUpInstructors')
                            ->label('Follow-up Instructors')
                            ->relationship(
                                name: 'followUpInstructors',
                                titleAttribute: 'name',
                                modifyQueryUsing: fn (Builder $query) =>
                                    $query->where(
                                        'role',
                                        'instructor'
                                    )
                            )
                            ->multiple()
                            ->searchable()
                            ->preload()
                            ->helperText(
                                'Select all instructors who may receive and follow up students in this course.'
                            )
                            ->columnSpanFull(),

                        Forms\Components\Select::make('prerequisite_lesson_id')
                            ->label('Required Previous Lesson')
                            ->options(function (?Lesson $record): array {
                                return Lesson::query()
                                    ->where('is_published', true)
                                    ->when(
                                        $record,
                                        fn (Builder $query) =>
                                            $query->where(
                                                'id',
                                                '!=',
                                                $record->id
                                            )
                                    )
                                    ->orderBy('title')
                                    ->pluck('title', 'id')
                                    ->toArray();
                            })
                            ->searchable()
                            ->preload()
                            ->nullable()
                            ->placeholder('No previous lesson required')
                            ->helperText('Optional. Select the lesson students must complete before starting this lesson.'),

                        Forms\Components\Textarea::make('description')
                            ->label('Short Description')
                            ->placeholder('Write a short summary of what the student will learn.')
                            ->rows(3)
                            ->columnSpanFull()
                            ->helperText('This appears on lesson cards and the lesson landing page.'),

                        Forms\Components\FileUpload::make('cover_image')
                            ->label('Cover Image')
                            ->image()
                            ->disk('public')
                            ->directory('lessons/covers')
                            ->visibility('public')
                            ->imageEditor()
                            ->imageResizeMode('cover')
                            ->imageCropAspectRatio('12:7')
                            ->imageResizeTargetWidth('1200')
                            ->imageResizeTargetHeight('700')
                            ->maxSize(2048)
                            ->acceptedFileTypes([
                                'image/jpeg',
                                'image/png',
                                'image/webp',
                            ])
                            ->downloadable()
                            ->openable()
                            ->helperText('Recommended: 1200 x 700 px. Max: 2MB. Use optimized JPG/WebP.'),

                        Forms\Components\TextInput::make('video_url')
                            ->label('Intro Video URL')
                            ->url()
                            ->placeholder('https://youtu.be/...')
                            ->helperText('Optional. Add a YouTube intro video link if available.'),

                        Forms\Components\FileUpload::make('pdf')
                            ->label('Downloadable PDF Material')
                            ->disk('public')
                            ->directory('lessons/pdfs')
                            ->visibility('public')
                            ->acceptedFileTypes(['application/pdf'])
                            ->maxSize(5120)
                            ->downloadable()
                            ->openable()
                            ->preserveFilenames()
                            ->helperText('Optional course notes/workbook. Max: 5MB.'),

                        Forms\Components\Select::make('category')
                            ->label('Category')
                            ->options([
                                'Bible Study' => 'Bible Study',
                                'Christian Life' => 'Christian Life',
                                'Prayer' => 'Prayer',
                                'Family' => 'Family',
                                'Health' => 'Health',
                                'Children Ministry' => 'Children Ministry',
                                'Youth' => 'Youth',
                                'Prophecy' => 'Prophecy',
                                'Discipleship' => 'Discipleship',
                            ])
                            ->searchable()
                            ->placeholder('Select category'),

                        Forms\Components\Select::make('level')
                            ->label('Level')
                            ->options([
                                'Beginner' => 'Beginner',
                                'Intermediate' => 'Intermediate',
                                'Advanced' => 'Advanced',
                            ])
                            ->searchable()
                            ->placeholder('Select level'),

                        Forms\Components\Toggle::make('is_published')
                            ->label('Published')
                            ->default(false)
                            ->onColor('success')
                            ->helperText('Turn this on when the lesson is ready to appear on the public website.'),

                    ])
                    ->columns(2),

                Forms\Components\Section::make('Course Timeline & Schedule Settings')
                    ->description(
                        'The course owner/admin sets the allocated course time. Students choose their study pace, and the system calculates the target completion date.'
                    )
                    ->schema([

                        Forms\Components\TextInput::make('estimated_duration_minutes')
                            ->label('Total Course Time')
                            ->numeric()
                            ->minValue(1)
                            ->default(180)
                            ->required()
                            ->suffix('minutes')
                            ->live(onBlur: true)
                            ->placeholder('Example: 120')
                            ->helperText('Total time allocated by the course owner. Example: 60 = 1 hour, 120 = 2 hours, 180 = 3 hours.'),

                        Forms\Components\Placeholder::make('duration_preview')
                            ->label('Duration Preview')
                            ->content(function (Forms\Get $get): string {
                                $minutesTotal = (int) (
                                    $get('estimated_duration_minutes') ?: 180
                                );

                                $hours = intdiv($minutesTotal, 60);
                                $minutes = $minutesTotal % 60;

                                if ($hours > 0 && $minutes > 0) {
                                    return "{$hours} hour(s) {$minutes} minute(s)";
                                }

                                if ($hours > 0) {
                                    return "{$hours} hour(s)";
                                }

                                return "{$minutes} minute(s)";
                            }),

                        Forms\Components\Select::make('recommended_study_pace')
                            ->label('Recommended Study Pace')
                            ->options([
                                Lesson::PACE_RELAXED => 'Taratibu - 1 hour/week',
                                Lesson::PACE_REGULAR => 'Kawaida - 3 hours/week',
                                Lesson::PACE_INTENSIVE => 'Haraka - 5 hours/week',
                                Lesson::PACE_CUSTOM => 'Ratiba Maalum - Student chooses hours/week',
                            ])
                            ->default(Lesson::PACE_REGULAR)
                            ->searchable()
                            ->required()
                            ->helperText('This is the recommended/default learning pace for students.'),

                        Forms\Components\TextInput::make('min_completion_days')
                            ->label('Minimum Completion Days')
                            ->numeric()
                            ->minValue(1)
                            ->placeholder('Example: 3')
                            ->rules([
                                fn (Forms\Get $get) =>
                                    function (
                                        string $attribute,
                                        $value,
                                        \Closure $fail
                                    ) use ($get) {
                                        $maxDays = (int) $get(
                                            'max_completion_days'
                                        );

                                        if (
                                            $value
                                            && $maxDays
                                            && (int) $value > $maxDays
                                        ) {
                                            $fail(
                                                'Minimum completion days cannot be greater than maximum completion days.'
                                            );
                                        }
                                    },
                            ])
                            ->helperText('Optional. Prevents unrealistic short completion time.'),

                        Forms\Components\TextInput::make('max_completion_days')
                            ->label('Maximum Completion Days')
                            ->numeric()
                            ->minValue(1)
                            ->placeholder('Example: 30')
                            ->rules([
                                fn (Forms\Get $get) =>
                                    function (
                                        string $attribute,
                                        $value,
                                        \Closure $fail
                                    ) use ($get) {
                                        $minDays = (int) $get(
                                            'min_completion_days'
                                        );

                                        if (
                                            $value
                                            && $minDays
                                            && (int) $value < $minDays
                                        ) {
                                            $fail(
                                                'Maximum completion days cannot be less than minimum completion days.'
                                            );
                                        }
                                    },
                            ])
                            ->helperText('Optional. Maximum recommended days to complete this course.'),

                        Forms\Components\DatePicker::make('course_deadline')
                            ->label('Course Deadline')
                            ->native(false)
                            ->placeholder('Select deadline date')
                            ->helperText('Optional. Student target completion date should not go beyond this date.'),

                        Forms\Components\Toggle::make('allow_schedule_reset')
                            ->label('Allow Student to Reset Schedule')
                            ->default(true)
                            ->onColor('success')
                            ->helperText('If enabled, students may later change their learning schedule.'),

                        Forms\Components\TextInput::make('reminder_days_before_deadline')
                            ->label('Reminder Days Before Deadline')
                            ->numeric()
                            ->minValue(1)
                            ->placeholder('Example: 2')
                            ->helperText('Optional. Used later for reminders before student target/deadline.'),

                        Forms\Components\Placeholder::make('schedule_example')
                            ->label('Example')
                            ->content(function (Forms\Get $get): string {
                                $minutesTotal = (int) (
                                    $get('estimated_duration_minutes') ?: 120
                                );

                                $estimatedHours = max(
                                    1,
                                    (int) ceil($minutesTotal / 60)
                                );

                                if ($estimatedHours <= 3) {
                                    return 'For a short lesson like 2 hours: Taratibu ≈ 2 weeks, Kawaida ≈ 1 week, Haraka ≈ 3 days.';
                                }

                                return "For this {$estimatedHours}-hour lesson, the system will calculate target dates based on student pace.";
                            })
                            ->columnSpanFull(),

                    ])
                    ->columns(2)
                    ->collapsible(),

                Forms\Components\Section::make('Course Overview')
                    ->description('Write the lesson overview, objectives, and introduction here.')
                    ->schema([
                        Forms\Components\RichEditor::make('content')
                            ->label('Overview Content')
                            ->placeholder('Write the course overview, learning objectives, main scripture, and course structure here.')
                            ->toolbarButtons([
                                'bold',
                                'italic',
                                'underline',
                                'bulletList',
                                'orderedList',
                                'blockquote',
                                'link',
                                'undo',
                                'redo',
                            ])
                            ->columnSpanFull()
                            ->helperText('Do not put all module/topic content here. Use this area for course overview only.'),
                    ]),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([

                Tables\Columns\ImageColumn::make('cover_image')
                    ->label('Cover')
                    ->disk('public')
                    ->square(),

                Tables\Columns\TextColumn::make('title')
                    ->label('Course Title')
                    ->searchable()
                    ->sortable()
                    ->wrap()
                    ->weight('bold'),

                Tables\Columns\TextColumn::make('prerequisiteLesson.title')
                    ->label('Previous Lesson')
                    ->placeholder('None')
                    ->searchable()
                    ->toggleable(),

                Tables\Columns\TextColumn::make('leadInstructor.name')
                    ->label('Lead Instructor')
                    ->placeholder('Not assigned')
                    ->searchable()
                    ->sortable(),

                Tables\Columns\TextColumn::make('category')
                    ->label('Category')
                    ->badge()
                    ->placeholder('No category')
                    ->searchable(),

                Tables\Columns\TextColumn::make('level')
                    ->label('Level')
                    ->badge()
                    ->placeholder('No level')
                    ->searchable(),

                Tables\Columns\TextColumn::make('estimated_duration_label')
                    ->label('Owner Time')
                    ->placeholder('—')
                    ->sortable(
                        query: function (
                            Builder $query,
                            string $direction
                        ): Builder {
                            return $query->orderBy(
                                'estimated_duration_minutes',
                                $direction
                            );
                        }
                    )
                    ->toggleable(),

                Tables\Columns\TextColumn::make('recommended_study_pace')
                    ->label('Recommended Pace')
                    ->formatStateUsing(
                        fn ($state) => match ($state) {
                            Lesson::PACE_RELAXED => 'Taratibu',
                            Lesson::PACE_REGULAR => 'Kawaida',
                            Lesson::PACE_INTENSIVE => 'Haraka',
                            Lesson::PACE_CUSTOM => 'Ratiba Maalum',
                            default => '—',
                        }
                    )
                    ->badge()
                    ->toggleable(),

                Tables\Columns\TextColumn::make('default_completion_label')
                    ->label('Estimated Completion')
                    ->placeholder('—')
                    ->toggleable(),

                Tables\Columns\TextColumn::make('min_completion_days')
                    ->label('Min Days')
                    ->placeholder('—')
                    ->sortable()
                    ->toggleable(
                        isToggledHiddenByDefault: true
                    ),

                Tables\Columns\TextColumn::make('max_completion_days')
                    ->label('Max Days')
                    ->placeholder('—')
                    ->sortable()
                    ->toggleable(
                        isToggledHiddenByDefault: true
                    ),

                Tables\Columns\TextColumn::make('course_deadline')
                    ->label('Deadline')
                    ->date(\App\Support\EatDisplay::DATE)
                    ->placeholder('—')
                    ->sortable()
                    ->toggleable(),

                Tables\Columns\IconColumn::make('allow_schedule_reset')
                    ->label('Reset')
                    ->boolean()
                    ->toggleable(),

                Tables\Columns\IconColumn::make('is_published')
                    ->label('Published')
                    ->boolean(),

                Tables\Columns\TextColumn::make('modules_count')
                    ->label('Modules')
                    ->counts('modules')
                    ->sortable(),

                Tables\Columns\TextColumn::make('enrollments_count')
                    ->label('Students')
                    ->counts('enrollments')
                    ->sortable()
                    ->toggleable(),

                Tables\Columns\TextColumn::make('created_at')
                    ->label('Created')
                    ->dateTime(\App\Support\EatDisplay::DATE, \App\Support\EatDisplay::ZONE)
                    ->sortable(),

            ])
            ->filters([

                Tables\Filters\TernaryFilter::make('is_published')
                    ->label('Published'),

                Tables\Filters\SelectFilter::make('lead_instructor_id')
                    ->label('Lead Instructor')
                    ->relationship(
                        name: 'leadInstructor',
                        titleAttribute: 'name',
                        modifyQueryUsing: fn (Builder $query) =>
                            $query->where(
                                'role',
                                'instructor'
                            )
                    )
                    ->searchable()
                    ->preload(),

                Tables\Filters\SelectFilter::make('prerequisite_lesson_id')
                    ->label('Required Previous Lesson')
                    ->relationship(
                        'prerequisiteLesson',
                        'title'
                    )
                    ->searchable()
                    ->preload(),

                Tables\Filters\SelectFilter::make('category')
                    ->label('Category')
                    ->options([
                        'Bible Study' => 'Bible Study',
                        'Christian Life' => 'Christian Life',
                        'Prayer' => 'Prayer',
                        'Family' => 'Family',
                        'Health' => 'Health',
                        'Children Ministry' => 'Children Ministry',
                        'Youth' => 'Youth',
                        'Prophecy' => 'Prophecy',
                        'Discipleship' => 'Discipleship',
                    ]),

                Tables\Filters\SelectFilter::make('level')
                    ->label('Level')
                    ->options([
                        'Beginner' => 'Beginner',
                        'Intermediate' => 'Intermediate',
                        'Advanced' => 'Advanced',
                    ]),

                Tables\Filters\SelectFilter::make('recommended_study_pace')
                    ->label('Recommended Pace')
                    ->options([
                        Lesson::PACE_RELAXED => 'Taratibu',
                        Lesson::PACE_REGULAR => 'Kawaida',
                        Lesson::PACE_INTENSIVE => 'Haraka',
                        Lesson::PACE_CUSTOM => 'Ratiba Maalum',
                    ]),
            ])
            ->actions([

                Tables\Actions\Action::make('viewPublic')
                    ->label('View')
                    ->icon('heroicon-o-eye')
                    ->color('gray')
                    ->url(
                        fn (Lesson $record): string =>
                            route(
                                'lessons.show',
                                $record->slug
                            )
                    )
                    ->openUrlInNewTab(),

                Tables\Actions\Action::make('sendReminder')
                    ->label('Send Reminder')
                    ->icon('heroicon-o-bell-alert')
                    ->color('warning')
                    ->modalHeading('Check Pending Students')
                    ->modalDescription(
                        'This checks enrolled students who have not fully completed the lesson requirements.'
                    )
                    ->requiresConfirmation()
                    ->action(function (Lesson $record): void {
                        /*
                        |--------------------------------------------------------------------------
                        | Check published learning content
                        |--------------------------------------------------------------------------
                        */
                        $publishedTopicsCount = $record
                            ->modules()
                            ->where(
                                'is_published',
                                true
                            )
                            ->withCount([
                                'topics' =>
                                    fn (Builder $query) =>
                                        $query->where(
                                            'is_published',
                                            true
                                        ),
                            ])
                            ->get()
                            ->sum('topics_count');

                        if ($publishedTopicsCount <= 0) {
                            AdminNotification::make()
                                ->title('No published topics found')
                                ->body(
                                    'This lesson has no published topics to track.'
                                )
                                ->warning()
                                ->send();

                            return;
                        }

                        /*
                        |--------------------------------------------------------------------------
                        | Centralized completion check
                        |--------------------------------------------------------------------------
                        |
                        | Do NOT use completed topic count as whole lesson
                        | completion.
                        |
                        | Lesson::isCompletedBy() includes:
                        |
                        | - all published module topics
                        | - required module quiz attempts
                        | - required final quiz pass
                        |
                        */
                        $pendingStudents = 0;

                        $enrollments = $record
                            ->enrollments()
                            ->with('user')
                            ->get();

                        foreach ($enrollments as $enrollment) {
                            $user = $enrollment->user;

                            if (! $user) {
                                continue;
                            }

                            if (
                                ! $record->isCompletedBy(
                                    $user
                                )
                            ) {
                                $pendingStudents++;
                            }
                        }

                        AdminNotification::make()
                            ->title('Reminder check completed')
                            ->body(
                                "Pending students: {$pendingStudents}. "
                                . 'You can connect email/SMS sending later.'
                            )
                            ->success()
                            ->send();
                    }),

                Tables\Actions\Action::make('students')
                    ->label('Students')
                    ->icon('heroicon-o-user-group')
                    ->color('info')
                    ->url(
                        fn (Lesson $record): string =>
                            LessonEnrollmentResource::getUrl('index', [
                                'tableFilters' => [
                                    'lesson_id' => [
                                        'value' => $record->id,
                                    ],
                                ],
                            ])
                    )
                    ->visible(
                        fn (): bool =>
                            auth()->user()?->role === 'instructor'
                    ),

                Tables\Actions\Action::make('joinLink')
                    ->label('Join Link')
                    ->icon('heroicon-o-link')
                    ->color('primary')
                    ->url(
                        fn (): string =>
                            route('instructor.enrollment-links.index')
                    )
                    ->visible(
                        fn (): bool =>
                            auth()->user()?->role === 'instructor'
                    ),

                Tables\Actions\Action::make('questions')
                    ->label('Q&A')
                    ->icon('heroicon-o-chat-bubble-left-right')
                    ->color('gray')
                    ->url(
                        fn (Lesson $record): string =>
                            LessonQuestionResource::getUrl('index', [
                                'tableFilters' => [
                                    'lesson_id' => [
                                        'value' => $record->id,
                                    ],
                                ],
                            ])
                    )
                    ->visible(
                        fn (): bool =>
                            auth()->user()?->role === 'instructor'
                    ),

                Tables\Actions\Action::make('quizResults')
                    ->label('Quiz Results')
                    ->icon('heroicon-o-document-chart-bar')
                    ->color('gray')
                    ->url(
                        fn (): string =>
                            QuizResultResource::getUrl('index')
                    )
                    ->visible(
                        fn (): bool =>
                            auth()->user()?->role === 'instructor'
                    ),

                Tables\Actions\EditAction::make()
                    ->label('Manage Course')
                    ->visible(
                        fn (): bool =>
                            auth()->user()?->role === 'admin'
                    ),

                Tables\Actions\DeleteAction::make()
                    ->requiresConfirmation()
                    ->visible(
                        fn (): bool =>
                            auth()->user()?->role === 'admin'
                    ),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make()
                        ->visible(
                            fn (): bool =>
                                auth()->user()?->role === 'admin'
                        ),
                ]),
            ])
            ->defaultSort(
                'created_at',
                'desc'
            );
    }

    public static function getEloquentQuery(): Builder
    {
        $query = parent::getEloquentQuery()
            ->with([
                'prerequisiteLesson',
                'leadInstructor',
                'followUpInstructors',
            ]);

        if (
            auth()->user()?->role === 'instructor'
        ) {
            $instructorId = auth()->id();

            return $query->where(
                function (Builder $query) use ($instructorId) {
                    $query
                        ->where(
                            'lead_instructor_id',
                            $instructorId
                        )
                        ->orWhereHas(
                            'followUpInstructors',
                            fn (Builder $query) =>
                                $query->where(
                                    'users.id',
                                    $instructorId
                                )
                        )
                        ->orWhere(
                            'instructor_id',
                            $instructorId
                        );
                }
            );
        }

        return $query;
    }

    public static function getRelations(): array
    {
        return [
            ModulesRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListLessons::route('/'),
            'create' => Pages\CreateLesson::route('/create'),
            'edit' => Pages\EditLesson::route('/{record}/edit'),
        ];
    }
}