<?php

namespace App\Http\Controllers;

use App\Services\CriticalQuestions;

class SeoController extends Controller
{
    public function sitemap(CriticalQuestions $critical)
    {
        return $this->tryAction('tạo sitemap', function () use ($critical) {
            $urls = [route('home'), route('courses.index')];

            foreach (array_keys(config('courses.items')) as $slug) {
                $urls[] = route('courses.show', $slug);
            }

            array_push($urls, route('schedule'), route('schools'), route('quiz.show'), route('tips'), route('contact'), route('privacy'), route('account-deletion'));

            $urls[] = route('critical.index');

            foreach ($critical->all() as $question) {
                $urls[] = route('critical.show', $question['slug']);
            }

            return response()
                ->view('sitemap', ['urls' => $urls])
                ->header('Content-Type', 'application/xml; charset=UTF-8');
        });
    }

    public function robots()
    {
        return $this->tryAction('tạo robots.txt', function () {
            $lines = config('site.indexable')
                ? ['User-agent: *', 'Disallow: /thi-thu/api/', '', 'Sitemap: '.route('sitemap')]
                : ['User-agent: *', 'Disallow: /'];

            return response(implode("\n", $lines)."\n")->header('Content-Type', 'text/plain; charset=UTF-8');
        });
    }
}
