<?php
namespace Tests\Feature;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;
final class UzimaApiGateTest extends TestCase {
    public function test_mobile_endpoints(): void {
        $this->assertSame(':memory:', config('database.connections.sqlite.database'));
        $this->assertSame('sqlite',config('database.default'));
        $this->getJson('/api/mobile/v1/study/login')->assertStatus(405);
        foreach (['my-courses','resume'] as $path) {
            $this->getJson('/api/mobile/v1/study/'.$path)->assertUnauthorized();
        }
        Schema::create('testimonials',function($t){
            $t->id(); $t->string('name'); $t->string('title'); $t->text('message');
            $t->boolean('is_published'); $t->timestamps();
        });
        foreach ([true,false] as $published) {
            \Illuminate\Support\Facades\DB::table('testimonials')->insert([
                'name'=>'Test','title'=>$published?'Public':'Hidden','message'=>'Example','is_published'=>$published,
            ]);
        }
        $this->getJson('/api/mobile/v1/testimonials')->assertOk()->assertJsonCount(1,'data')->assertJsonPath('data.0.title','Public');
    }
}
