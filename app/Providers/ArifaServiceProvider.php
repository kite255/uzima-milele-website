<?php
namespace App\Providers;

use App\Services\Arifa;
use Illuminate\Support\Facades\{Route,Schedule};
use Illuminate\Support\ServiceProvider;

class ArifaServiceProvider extends ServiceProvider
{
    public function boot(): void {
        if (!Arifa::active()) return;
        if (!$this->app->routesAreCached()) {
            Route::prefix('api/mobile/v1/notifications')->middleware(['api','throttle:60,1'])->group(function(){
                Route::get('/',[Arifa::class,'history']);
                Route::post('/state',[Arifa::class,'state'])->middleware('auth:sanctum');
            });
        }
        foreach(Arifa::MODELS as $kind=>$class){
            $class::saved(fn($item)=>app(Arifa::class)->capture($kind,$item));
            $class::deleted(fn($item)=>app(Arifa::class)->capture($kind,$item,true));
        }
        $this->app->booted(function(){
            Schedule::call(fn()=>app(Arifa::class)->dispatch())->name('arifa:dispatch')->everyMinute()->withoutOverlapping(20);
        });
    }
}
