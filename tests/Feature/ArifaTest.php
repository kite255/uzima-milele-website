<?php
namespace Tests\Feature;
use Tests\TestCase;
use Illuminate\Support\Facades\{DB,Schema,Http};
use App\Models\{User,Devotion};
use App\Services\Arifa;
use App\Filament\Pages\ArifaCenter;
use Laravel\Sanctum\Sanctum;

class ArifaTest extends TestCase {
    protected function setUp():void{
        parent::setUp();
        $this->assertSame(':memory:',config('database.connections.sqlite.database'));
        $this->assertSame('sqlite',config('database.default'));
        Http::preventStrayRequests();
        Schema::create('users',fn($t)=>$t->id());
        (require database_path('migrations/2026_12_23_010000_create_arifa_tables.php'))->up();
    }
    public function test_published_history_is_due_once_and_can_be_withdrawn():void{
        $d=new Devotion;
        $d->forceFill(['id'=>42,'slug'=>'amani','title'=>'Amani','published_at'=>now('Africa/Dar_es_Salaam')->addDay()->toDateString()]);
        $d->wasRecentlyCreated=true;
        $service=app(Arifa::class);
        $service->capture('tafakari',$d);
        $this->getJson('/api/mobile/v1/notifications')->assertOk()->assertJsonCount(0,'data');
        $d->published_at=now()->subDays(2);
        $service->capture('tafakari',$d);
        $service->capture('tafakari',$d);
        $service->dispatch();
        $this->getJson('/api/mobile/v1/notifications')->assertOk()->assertJsonCount(1,'data')->assertJsonPath('data.0.slug','amani');
        $service->capture('tafakari',$d,true);
        $this->getJson('/api/mobile/v1/notifications')->assertJsonCount(0,'data');
        Http::assertNothingSent();
    }
    public function test_production_requires_separate_project():void{
        $this->app['env']='production';
        try {
            foreach(['','uzima-milele-development','bad/path'] as $v){
                config(['arifa.project'=>$v]);
                $this->assertNull(Arifa::project());
            }
            config(['arifa.project'=>'example-prod-123']);
            $this->assertSame('example-prod-123',Arifa::project());
        }finally{$this->app['env']='testing';}
        Http::assertNothingSent();
    }
    public function test_account_isolation_and_permissions():void{
        $url='/api/mobile/v1/notifications/state';
        $this->postJson($url,['changes'=>[]])->assertUnauthorized();
        foreach([1,2] as $id){
            DB::table('users')->insert(['id'=>$id]);
            $u=new User;
            $u->forceFill(['id'=>$id,'role'=>'student']);
            Sanctum::actingAs($u);
            $this->assertFalse(ArifaCenter::canAccess());
            if($id===1){
                $this->postJson($url,['changes'=>[['key'=>'tafakari/amani','state'=>'deleted']]])->assertOk()->assertJsonPath('data.tafakari/amani','deleted');
                $this->postJson($url,['changes'=>[['key'=>'../bad','state'=>'read']]])->assertUnprocessable();
            }else $this->postJson($url,['changes'=>[]])->assertOk()->assertJsonCount(0,'data');
        }
    }
}
