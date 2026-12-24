<?php

namespace App\Filament\Resources;

use App\Filament\Resources\DevotionResource\Pages;
use App\Models\Devotion;
use App\Models\EmailSetting;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\Section;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\TimePicker;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class DevotionResource extends Resource
{
    protected static ?string $model = Devotion::class;

    protected static ?string $navigationIcon = 'heroicon-o-book-open';

    protected static ?string $navigationLabel = 'Devotions';

    protected static ?string $modelLabel = 'Devotion';

    protected static ?string $pluralModelLabel = 'Devotions';

    protected static ?string $navigationGroup = 'Content Management';

    protected static ?int $navigationSort = 1;

    /*
    |--------------------------------------------------------------------------
    | Admin Only
    |--------------------------------------------------------------------------
    */

    protected static function canManageDevotions(): bool
    {
        $user = auth()->user();

        $panel = \Filament\Facades\Filament::getCurrentPanel()?->getId();

        return $user?->role === 'admin'
            || ($user?->hasStaffPermission('devotions.manage') === true
                && ($panel === 'devotions'
                    || ($panel === 'admin' && $user->role === 'instructor')));
    }

    public static function canDeleteAny(): bool
    {
        return static::canManageDevotions();
    }

    public static function canView(Model $record): bool
    {
        return static::canManageDevotions();
    }

    public static function shouldRegisterNavigation(): bool
    {
        return static::canManageDevotions();
    }

    public static function canViewAny(): bool
    {
        return static::canManageDevotions();
    }

    public static function canCreate(): bool
    {
        return static::canManageDevotions();
    }

    public static function canEdit(Model $record): bool
    {
        return static::canManageDevotions();
    }

    public static function canDelete(Model $record): bool
    {
        return static::canManageDevotions();
    }

    /*
    |--------------------------------------------------------------------------
    | Form
    |--------------------------------------------------------------------------
    */

    public static function form(Form $form): Form
    {
        return $form->schema([

            /*
            |--------------------------------------------------------------------------
            | Basic Information
            |--------------------------------------------------------------------------
            */

            Section::make('Basic Information')
                ->description(
                    'Enter the main information for this devotion.'
                )
                ->schema([

                    TextInput::make('title')
                        ->label('Title')
                        ->required()
                        ->maxLength(255)
                        ->live(onBlur: true)
                        ->afterStateUpdated(
                            function ($state, callable $set): void {
                                if (filled($state)) {
                                    $set(
                                        'slug',
                                        Str::slug($state)
                                    );
                                }
                            }
                        ),

                    TextInput::make('slug')
                        ->label('Slug')
                        ->required()
                        ->maxLength(255)
                        ->unique(
                            table: 'devotions',
                            column: 'slug',
                            ignoreRecord: true
                        )
                        ->helperText(
                            'Automatically generated from the title. You may edit it if needed.'
                        ),

                    DatePicker::make('published_at')
                        ->label('Publication Date')
                        ->required(fn (?Devotion $record): bool => $record?->published_at !== null)
                        ->helperText(fn (?Devotion $record): string => $record?->published_at !== null
                            ? 'Today or earlier is published; a future date schedules publication. Existing dated devotions cannot be reverted to drafts here.'
                            : 'Leave empty to save privately as a draft. Choose today to publish now, or a future date to schedule publication.')
                        ->live(),

                    TimePicker::make('email_send_time')
                        ->label('Email Send Time')
                        ->seconds(false)
                        ->native(false)
                        ->default(
                            fn (): string =>
                                EmailSetting::current()
                                    ->default_devotion_send_time
                        )
                        ->helperText(
                            'Defaults to the devotion email time configured in Email Settings. You can override it for this devotion.'
                        ),

                    FileUpload::make('image')
                        ->label('Featured Image')
                        ->image()
                        ->disk('public')
                        ->directory('devotions')
                        ->visibility('public')
                        ->imageEditor()
                        ->imageResizeMode('cover')
                        ->imageCropAspectRatio('12:7')
                        ->imageResizeTargetWidth('1200')
                        ->imageResizeTargetHeight('700')
                        ->imagePreviewHeight('180')
                        ->maxSize(2048)
                        ->acceptedFileTypes([
                            'image/jpeg',
                            'image/png',
                            'image/webp',
                        ])
                        ->downloadable()
                        ->openable()
                        ->helperText(
                            'Recommended: 1200 × 700 px. Maximum size: 2 MB. Use JPG, PNG, or WebP.'
                        )
                        ->columnSpanFull(),

                ])
                ->columns(['default' => 1, 'md' => 2]),

            /*
            |--------------------------------------------------------------------------
            | Structured Devotion
            |--------------------------------------------------------------------------
            */

            Section::make('Structured Devotion')
                ->description(
                    'These fields control the structured devotion page shown to readers.'
                )
                ->schema([

                    RichEditor::make('feature_text')
                        ->label('Ujumbe wa Leo')
                        ->helperText(
                            'Write the main message of the devotion.'
                        )
                        ->toolbarButtons([
                            'bold',
                            'italic',
                            'bulletList',
                            'orderedList',
                            'link',
                            'undo',
                            'redo',
                        ])
                        ->columnSpanFull(),

                    RichEditor::make('lesson')
                        ->label('Funzo la Leo')
                        ->helperText(
                            'Write the practical lesson or action the reader should take.'
                        )
                        ->toolbarButtons([
                            'bold',
                            'italic',
                            'bulletList',
                            'orderedList',
                            'link',
                            'undo',
                            'redo',
                        ])
                        ->columnSpanFull(),

                    TextInput::make('scripture_reference')
                        ->label('Rejea ya Biblia')
                        ->placeholder('Isaya 40:31')
                        ->maxLength(255)
                        ->helperText(
                            'Enter the Bible reference only.'
                        ),

                    Textarea::make('scripture_text')
                        ->label('Aya ya Biblia')
                        ->placeholder(
                            'Bali wamngojeao Bwana watapata nguvu mpya...'
                        )
                        ->rows(4)
                        ->maxLength(3000)
                        ->helperText(
                            'Enter the Bible verse text.'
                        )
                        ->columnSpanFull(),

                    Textarea::make('ellen_white_quote')
                        ->label('Nukuu ya Ellen G. White')
                        ->placeholder(
                            'Enter the Ellen G. White quotation here.'
                        )
                        ->rows(4)
                        ->maxLength(3000)
                        ->helperText(
                            'Optional quotation from Ellen G. White.'
                        )
                        ->columnSpanFull(),

                    TextInput::make('ellen_white_reference')
                        ->label('Rejea ya Ellen G. White')
                        ->placeholder(
                            'Testimonies for the Church, vol. 9, p. 19.'
                        )
                        ->maxLength(255)
                        ->helperText(
                            'Enter the book/source and page reference.'
                        )
                        ->columnSpanFull(),

                ])
                ->columns(2),
        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | Table
    |--------------------------------------------------------------------------
    */

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn ($query) => $query->with('latestDevotionCampaign'))
            ->columns([
                Tables\Columns\ViewColumn::make('title')
                    ->label('Devotion')
                    ->grow()
                    ->view('filament.tables.columns.devotion-thumbnail')
                    ->searchable(['title', 'scripture_reference'])
                    ->sortable(),
                TextColumn::make('published_at')
                    ->label('Publication Date')
                    ->date(\App\Support\EatDisplay::DATE)
                    ->placeholder('Not scheduled')
                    ->sortable()
                    ->width('150px')
                    ->visibleFrom('xl'),
                TextColumn::make('publication_status')
                    ->label('Status')
                    ->width('110px')
                    ->visibleFrom('xl')
                    ->getStateUsing(fn (Devotion $record): string => $record->publicationStatus())
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'Published' => 'success',
                        'Scheduled' => 'info',
                        default => 'gray',
                    }),
                Tables\Columns\ViewColumn::make('email_summary')
                    ->label('Email Campaign')
                    ->width('210px')
                    ->visibleFrom('xl')
                    ->view('filament.tables.columns.devotion-email-summary'),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('publication_status')
                    ->options(['published' => 'Published', 'scheduled' => 'Scheduled', 'draft' => 'Draft'])
                    ->query(fn ($query, array $data) => match ($data['value'] ?? null) {
                        'published' => $query->whereNotNull('published_at')->whereDate('published_at', '<=', today()),
                        'scheduled' => $query->whereDate('published_at', '>', today()),
                        'draft' => $query->whereNull('published_at'),
                        default => $query,
                    }),
                Tables\Filters\SelectFilter::make('email_status')
                    ->label('Email campaign status')
                    ->options([
                        'none' => 'Not scheduled',
                        'draft' => 'Campaign Draft',
                        'partial_failure' => 'Completed with failures',
                        'scheduled' => 'Scheduled',
                        'queued' => 'Queued',
                        'sending' => 'Sending',
                        'paused' => 'Paused',
                        'completed' => 'Completed',
                        'sent' => 'Sent',
                        'failed' => 'Failed',
                        'cancelled' => 'Cancelled',
                    ])
                    ->query(fn ($query, array $data) => match ($data['value'] ?? null) {
                        null, '' => $query,
                        'none' => $query->whereDoesntHave('latestDevotionCampaign'),
                        'partial_failure' => $query->whereHas('latestDevotionCampaign', fn ($q) => $q->whereIn('status', ['completed', 'sent'])->where('failed_count', '>', 0)),
                        default => $query->whereHas('latestDevotionCampaign', fn ($q) => $q->where('status', $data['value'])),
                    }),
                Tables\Filters\Filter::make('publication_date')
                    ->form([
                        DatePicker::make('from'),
                        DatePicker::make('until'),
                    ])
                    ->query(fn ($query, array $data) => $query
                        ->when($data['from'] ?? null, fn ($q, $date) => $q->whereDate('published_at', '>=', $date))
                        ->when($data['until'] ?? null, fn ($q, $date) => $q->whereDate('published_at', '<=', $date))),
            ])
            ->defaultSort('published_at', 'desc')
            ->poll('30s')
            ->actions([
                Tables\Actions\EditAction::make()->iconButton()->tooltip('Edit devotion'),
                Tables\Actions\ActionGroup::make([
                    Tables\Actions\Action::make('previewDevotion')
                        ->label('Preview')
                        ->icon('heroicon-o-eye')
                        ->modalHeading(fn (Devotion $record): string => $record->title)
                        ->modalContent(function (Devotion $record) {
                            abort_unless(static::canView($record), 403);
                            return view('filament.tables.columns.devotion-preview', ['devotion' => $record]);
                        })
                        ->modalSubmitAction(false)
                        ->modalCancelActionLabel('Close'),
                    Tables\Actions\Action::make('viewWebsite')
                        ->label('View on Website')
                        ->icon('heroicon-o-arrow-top-right-on-square')
                        ->visible(fn (Devotion $record): bool => static::canView($record) && $record->publicationStatus() === 'Published')
                        ->url(fn (Devotion $record): string => route('devotions.show', $record->slug))
                        ->openUrlInNewTab(),
                    Tables\Actions\Action::make('emailReport')
                        ->label('Email Report')
                        ->icon('heroicon-o-chart-bar')
                        ->visible(fn (Devotion $record): bool => $record->latestDevotionCampaign !== null)
                        ->modalHeading('Email Campaign Report')
                        ->modalContent(function (Devotion $record) {
                            abort_unless(static::canView($record), 403);
                            $campaign = $record->latestDevotionCampaign()->firstOrFail();
                            $counts = $campaign->recipients()
                                ->selectRaw('status, COUNT(*) as total')
                                ->groupBy('status')->pluck('total', 'status');
                            return view('filament.tables.columns.devotion-email-report', [
                                'campaign' => $campaign,
                                'counts' => $counts,
                                'opened' => $campaign->openedRecipientsCount(),
                                'clicked' => $campaign->recipients()->whereNotNull('first_clicked_at')->count(),
                            ]);
                        })
                        ->modalSubmitAction(false)
                        ->modalCancelActionLabel('Close'),
                    Tables\Actions\Action::make('campaignHistory')
                        ->label('Campaign History')
                        ->icon('heroicon-o-clock')
                        ->visible(fn (Devotion $record): bool => static::canView($record) && $record->latestDevotionCampaign !== null)
                        ->modalHeading('Email Campaign History')
                        ->modalWidth('5xl')
                        ->modalContent(function (Devotion $record) {
                            abort_unless(static::canView($record), 403);
                            return view('filament.tables.columns.devotion-campaign-history', [
                                'devotion' => $record,
                                ...app(\App\Services\Email\DevotionCampaignHistory::class)->report($record),
                            ]);
                        })
                        ->modalSubmitAction(false)
                        ->modalCancelActionLabel('Close'),
                    Tables\Actions\DeleteAction::make()->requiresConfirmation(),
                ]),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make(),
                ]),
            ]);
    }

    /*
    |--------------------------------------------------------------------------
    | Relations
    |--------------------------------------------------------------------------
    */

    public static function getRelations(): array
    {
        return [];
    }

    /*
    |--------------------------------------------------------------------------
    | Pages
    |--------------------------------------------------------------------------
    */

    public static function getPages(): array
    {
        return [
            'index' =>
                Pages\ListDevotions::route('/'),

            'create' =>
                Pages\CreateDevotion::route('/create'),

            'edit' =>
                Pages\EditDevotion::route('/{record}/edit'),
        ];
    }
}