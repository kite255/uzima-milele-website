<?php
namespace App\Filament\Pages;
use App\Services\Arifa;
use Carbon\CarbonImmutable as Clock;
use Filament\Pages\Page;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class ArifaCenter extends Page
{
    protected static ?string $navigationIcon='heroicon-o-bell';
    protected static ?string $title='Arifa za simu';
    protected static string $view='filament.pages.arifa-center';
    public string $noticeTitle='';
    public string $message='';
    public string $scheduled='';
    #[\Livewire\Attributes\Locked]
    public string $draftId;
    public static function canAccess():bool{
        return Arifa::active() && auth()->user()?->role==='admin';
    }
    public function mount():void{
        abort_unless(static::canAccess(),403);
        $this->draftId=(string)Str::uuid();
    }
    public function schedule():void{
        abort_unless(static::canAccess(),403);
        $this->validate(['noticeTitle'=>'required|string|max:120','message'=>'required|string|max:500','scheduled'=>'nullable|date_format:Y-m-d\\TH:i']);
        $now=Clock::now('UTC');
        $due=$this->scheduled?Clock::parse($this->scheduled,Arifa::TZ)->utc():$now;
        if($due->lt($now->startOfMinute())){$this->addError('scheduled','Chagua muda ujao.');return;}
        DB::table('arifa_items')->insertOrIgnore(['id'=>$this->draftId,'source'=>'general:'.$this->draftId,'kind'=>'general',
            'title'=>trim($this->noticeTitle),'body'=>trim($this->message),'due'=>$due]);
        $this->reset('noticeTitle','message','scheduled');
        $this->draftId=(string)Str::uuid();
    }
    public function withdraw(string $id):void{
        abort_unless(static::canAccess(),403);
        DB::table('arifa_items')->where('id',$id)->where('kind','general')->where('status','pending')->update(['status'=>'withdrawn']);
    }
    protected function getViewData():array{
        abort_unless(static::canAccess(),403);
        return ['entries'=>DB::table('arifa_items')->orderByDesc('due')->limit(100)->get(),
          'totals'=>DB::table('arifa_items')->selectRaw('status, count(*) as n')->groupBy('status')->get()];
    }
}
