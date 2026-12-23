<?php
namespace App\Services;

use Illuminate\Support\Facades\Http;

class ArifaTransport
{
    public function send(object $row):int {
        if(!Arifa::active() || app()->environment('testing') || config('arifa.send')!==true)return 0;
        $project=Arifa::project();
        if(!$project)return 0;
        $path=realpath((string)config('arifa.credentials'));
        if(!$path || !is_file($path) || str_starts_with($path,base_path().DIRECTORY_SEPARATOR) || (fileperms($path)&0007)!==0)return 0;
        $sa=json_decode(file_get_contents($path),true,16,JSON_THROW_ON_ERROR);
        if(($sa['type']??'')!=='service_account'||($sa['project_id']??'')!==$project
            || !str_ends_with($sa['client_email']??'','@'.$project.'.iam.gserviceaccount.com'))return 0;
        $scope='https://www.googleapis.com/auth/firebase.messaging';
        $now=time();
        $endpoint='https://oauth2.googleapis.com/token';
        $assertion=\Firebase\JWT\JWT::encode(['iss'=>$sa['client_email'],'scope'=>$scope,
            'aud'=>$endpoint,'iat'=>$now,'exp'=>$now+600],$sa['private_key'],'RS256');
        $token=Http::withoutRedirecting()->connectTimeout(5)->timeout(12)->asForm()->post($endpoint,[
            'grant_type'=>'urn:ietf:params:oauth:grant-type:jwt-bearer','assertion'=>$assertion])->throw()->json('access_token');
        if(!$token)return 0;
        $data=['type'=>$row->kind,'notice_id'=>$row->id];
        if($row->slug)$data['slug']=$row->slug;
        $response=Http::withToken($token)->withoutRedirecting()->connectTimeout(5)->timeout(12)
            ->post('https://fcm.googleapis.com/v1/projects/'.$project.'/messages:send',[
              'message'=>['topic'=>'uzima_public_'.$row->kind.'_v1','data'=>$data,
              'notification'=>['title'=>$row->title,'body'=>$row->body],
              'android'=>['notification'=>['channel_id'=>app()->environment('production')?'uzima_public_general_v1':'uzima_dev_general_v1','icon'=>'ic_stat_uzima_milele']]]]);
        return $response->status();
    }
}
