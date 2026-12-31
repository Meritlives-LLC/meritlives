<?php
namespace App\Filament\Pages;

use App\Models\CorporateRevision;
use Filament\Forms\{Form, Components as F};
use Filament\Pages\Page;
use Filament\Notifications\Notification;
use Livewire\Attributes\Locked;

class Corporate extends Page
{
    protected static string $view = 'filament.pages.corporate';
    protected static ?string $navigationGroup = 'Content';
    protected static ?string $navigationIcon = 'heroicon-o-globe-alt';
    protected static ?string $title = 'Corporate website';
    public array $data = [];
    #[Locked] public ?array $preview = null;
    #[Locked] public int $revision = 0;

    public static function canAccess(): bool
    {
        return ManageAboutPage::canAccess();
    }

    public function mount(): void
    {
        abort_unless(static::canAccess(),403);
        $this->revision = $this->latest();
        $this->form->fill(CorporateRevision::content(true));
    }

    private function latest(): int
    {
        return CorporateRevision::whereIn('event',['draft','published'])->max('id') ?? 0;
    }

    public function form(Form $form): Form
    {
        $text = fn($key,$limit=100) => F\TextInput::make($key)->required()->maxLength($limit);
        $links = fn($key) => F\Repeater::make($key)->schema([
            $text('label',50),
            $key === 'social' ? $text('href',300)->url()->regex('~^https://[a-z0-9.-]+/\S*$~iD')
                : F\Select::make('href')->label('Destination')->required()->options(collect([
                    '/', '/#divisions','/about','/about/team','/about/story','/news','/blog','/watch',
                    '/services','/products','/products/skillhub','/contact','/terms','/privacy','/cookies'
                ])->mapWithKeys(fn($path)=>[$path=>$path])->all()),
            ...($key === 'divisions' ? [$text('description',220)] : []),
        ])->maxItems(8)->minItems($key === 'divisions' ? 1 : 0)->defaultItems(0)->reorderableWithButtons();
        return $form->schema([
            F\Section::make('Brand and homepage')->description('Manage company information, mission and vision in About Page.')->schema([
                $text('brand',60),$text('tagline'),$text('headline',120),
                F\Textarea::make('intro')->required()->maxLength(600),$links('divisions')
            ]),
            F\Section::make('About menu and footer')->schema([
                $links('navigation'),$text('footer',250),$links('links'),$links('social')->helperText('Leave empty to use the original social profiles.')
            ]),
            F\Section::make('Search visibility')->schema([
                $text('seo_title',70),$text('seo_description',170),
                ...collect(['google','bing'])->map(fn($key)=>F\TextInput::make($key)->label(ucfirst($key).' verification code')->regex('/^[a-zA-Z0-9_-]+$/D')->maxLength(200))->all(),
                F\Toggle::make('exclude_search')->label('Disallow crawling of internal search results')
            ])
        ])->statePath('data');
    }

    public function review(): void
    {
        abort_unless(static::canAccess(),403);
        $this->preview = $this->form->getState();
    }

    public function save(bool $publish=false): void
    {
        abort_unless(static::canAccess(),403);
        $state = $this->form->getState();
        if ($publish && $state !== $this->preview) {
            Notification::make()->warning()->title('Preview the current changes before publishing')->send();
            return;
        }
        \Illuminate\Support\Facades\DB::transaction(function () use ($state,$publish) {
            \Illuminate\Support\Facades\DB::table('corporate_revisions')->orderByDesc('id')->lockForUpdate()->first();
            abort_if($this->latest() !== $this->revision,409,'Newer revision available. Reload before editing.');
            $this->revision = CorporateRevision::record($publish ? 'published' : 'draft',$state)->id;
        });
        Notification::make()->success()->title($publish ? 'Website published' : 'Draft saved')->send();
    }

    public function loadRevision(int $id): void
    {
        abort_unless(static::canAccess(),403);
        $this->form->fill(CorporateRevision::whereIn('event',['draft','published'])->findOrFail($id)->payload);
        $this->preview = null;
    }
}
