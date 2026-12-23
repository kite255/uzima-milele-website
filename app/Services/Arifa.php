<?php
namespace App\Services;

use App\Models\{Devotion,Lesson,WatotoVideo};
use Carbon\CarbonImmutable as Clock;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class Arifa
{
    public const MODELS=['tafakari'=>Devotion::class,'masomo'=>Lesson::class,'watoto'=>WatotoVideo::class];
    public const TZ='Africa/Dar_es_Salaam';
    public static function active():bool {
        return config('arifa.enabled')===true;
    }
    public static function project():?string {
        if(app()->environment('testing'))return null;
        if(app()->environment('local','staging'))return 'uzima-milele-development';
        if(!app()->environment('production'))return null;
        $project=(string)config('arifa.project');
        return preg_match('/^[a-z][a-z0-9-]{4,28}[a-z0-9]$/D',$project) && $project!=='uzima-milele-development' ? $project : null;
    }
    private static function items(){return DB::table('arifa_items');}
    public function capture(string $kind,$item,bool $deleted=false):void {
        if(!self::active())return;
        $source=$kind.':'.$item->getKey();
        $query=self::items()->where('source',$source);
        $date=$kind==='tafakari';
        if($deleted || !($date?$item->published_at:$item->is_published) || !preg_match('/^[A-Za-z0-9][A-Za-z0-9_-]{0,179}$/D',(string)$item->slug)){
            $query->update(['status'=>'withdrawn']);return;
        }
        $due=Clock::now('UTC');
        if($date){
            $day=$item->published_at->format('Y-m-d');
            $due=Clock::parse($day.' '.config('arifa.time'),self::TZ)->utc();
        }
        $values=['title'=>Str::limit(strip_tags($item->title),150,''),'slug'=>$item->slug,
            'body'=>match($kind){'tafakari'=>'Soma tafakari ya leo.','masomo'=>'Fungua somo hili la Biblia.',default=>'Tazama video ya watoto.'}];
        $prior=$query->first();
        if($prior){
            if($date)$values['due']=$due;
            if($prior->status==='withdrawn')$values['status']=$prior->attempted_at?'archived':'pending';
            $query->update($values);return;
        }
        if(!$item->wasRecentlyCreated && !$item->wasChanged($date?'published_at':'is_published'))return;
        self::items()->insertOrIgnore($values+['kind'=>$kind,'source'=>$source,'id'=>(string)Str::uuid(),'due'=>$due,
            'status'=>($date && $day<Clock::now(self::TZ)->toDateString())?'archived':'pending']);
    }
    public function history(){
        abort_unless(self::active(),404);
        $rows=self::items()->where('due','<=',Clock::now('UTC'))->where('status','!=','withdrawn')->orderByDesc('due')->limit(100)->get();
        return response()->json(['data'=>$rows->map(fn($r)=>['notice_id'=>$r->id,'type'=>$r->kind,'slug'=>$r->slug,
            'title'=>$r->title,'body'=>$r->body,'published_at'=>Clock::parse($r->due,'UTC')->toIso8601String()])]);
    }
    public function state(Request $request){
        abort_unless(self::active(),404);
        $data=$request->validate(['changes'=>'present|array|max:100','changes.*.key'=>['required','string','distinct','max:200','regex:~^(tafakari|masomo|watoto|general)/[a-zA-Z0-9_-]{1,180}$~D'],
            'changes.*.state'=>'required|in:read,unread,deleted']);
        $id=$request->user()->getKey();
        $changes=[];
        foreach($data['changes'] as $row)$changes[]=['user_id'=>$id,'item_key'=>$row['key'],'state'=>$row['state'],'changed_at'=>Clock::now('UTC')];
        if($changes)DB::table('arifa_states')->upsert($changes,['user_id','item_key'],['state','changed_at']);
        $states=DB::table('arifa_states')->where('user_id',$id)->orderByDesc('changed_at')->limit(500)->pluck('state','item_key');
        return response()->json(['data'=>(object)$states->all()])->header('Cache-Control','private, no-store');
    }
    public function dispatch():void {
        if(!self::active())return;
        $now=Clock::now('UTC');
        foreach(self::items()->where('status','pending')->where('due','<=',$now)->orderBy('due')->limit(20)->get() as $r){
            $q=self::items()->where('id',$r->id)->where('status','pending')->where('due',$r->due);
            if(config('arifa.send')!==true||!self::project()||Clock::parse($r->due,'UTC')->lt($now->subDay())){
                $q->update(['status'=>'archived']);continue;
            }
            if($r->kind!=='general'){
                $model=self::MODELS[$r->kind]::query()->where('slug',$r->slug);
                if($r->kind==='tafakari')$model->whereDate('published_at','<=',Clock::now(self::TZ)->toDateString());
                else $model->where('is_published',true);
                if(!$model->exists()){$q->update(['status'=>'withdrawn']);continue;}
            }
            if(!$q->update(['status'=>'sending','attempted_at'=>$now]))continue;
            try{$code=app(ArifaTransport::class)->send($r);}catch(\Throwable){$code=0;}
            self::items()->where('id',$r->id)->where('status','sending')->update(['status'=>$code===200?'accepted':'failed','http_code'=>$code]);
        }
    }
}
