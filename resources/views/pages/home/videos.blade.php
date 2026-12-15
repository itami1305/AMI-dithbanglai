@include('partials.video-player', ['videos' => $introVideos ?? collect(), 'sectionId' => 'video', 'title' => \App\Enums\VideoKind::Intro->label()])
