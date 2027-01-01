<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CorporateRevision extends Model
{
    public $timestamps = false;
    protected $fillable = ['event', 'actor', 'payload', 'created_at'];
    protected $casts = ['payload' => 'array', 'created_at' => 'datetime'];

    public static function content(bool $draft = false): array
    {
        $defaults = json_decode(file_get_contents(base_path('../content/corporate.json')), true, flags: JSON_THROW_ON_ERROR);
        $latest = static::whereIn('event', $draft ? ['draft','published'] : ['published'])->latest('id')->first();
        return array_replace($defaults, $latest?->payload ?? []);
    }

    public static function record(string $event, array $payload): self
    {
        abort_unless(\App\Filament\Pages\ManageAboutPage::canAccess(), 403);
        return static::create(['event'=>$event,'actor'=>auth()->id(),'payload'=>$payload,'created_at'=>now()]);
    }
}
