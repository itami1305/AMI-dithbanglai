@include('partials.video-player', ['videos' => $tipVideos ?? collect(), 'sectionId' => 'video-meo-thi', 'title' => \App\Enums\VideoKind::Tip->label()])
