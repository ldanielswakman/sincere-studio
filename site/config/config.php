<?php

/*

---------------------------------------
Kirby Configuration
---------------------------------------

By default you don't have to configure anything to
make Kirby work. For more fine-grained configuration
of the system, please check out http://getkirby.com/docs/advanced/options

*/

// revert these when moving to production
// c::set('cache', false);
// Only show detailed errors on localhost, never on the live site
c::set('debug', strpos($_SERVER['HTTP_HOST'] ?? '', 'localhost') !== false);

c::set('thumbs.presets', [
  'default' => ['quality' => 100]
]);

c::set('cache.ignore', ['cors']);

/*
---------------------------------------
Routes
---------------------------------------

Contact form Routing

*/
c::set('routes', [
  [
    'pattern' => 'contactform_post',
    'method' => 'POST',
    'action'  => function() {

      // The form always sends these fields; Uniform can't handle missing ones
      foreach (['message', 'email', 'name', 'source'] as $field) {
        if (!is_string(kirby()->request()->body()->get($field))) {
          return response::json(['success' => false, 'errors' => [$field => ['This field is missing']], 'code' => 400]);
        }
      }

      $form = new \Uniform\Form([
        'message' => [
          'rules' => ['required'],
          'message' => 'Please enter a message',
        ],
        'email' => [
          'rules' => ['required', 'email'],
          'message' => 'Please enter a valid email',
        ],
        'name' => [],
        'source' => [],
      ]);

      // Perform validation and execute guards.
      try {
        $form->withoutFlashing()
          ->withoutRedirect()
          ->guard();
      } catch (\Jevets\Kirby\Exceptions\TokenMismatchException $e) {
        // Only thrown in debug mode, otherwise Uniform adds a form error itself
        return response::json(['success' => false, 'errors' => ['csrf_token' => ['Your session timed out. Please reload the page and try again.']], 'code' => 403]);
      }

      $code = 200;

      if (!$form->success()) {

        $code = 400;

      } else {

        $from = (strlen($form->data('name')) > 0) ? $form->data('name') : $form->data('email');
        // If validation and guards passed, execute the action.
        $form->logAction([
          'file' => kirby()->roots()->site() . '/email.log',
        // ])->emailAction([
        //   'to' => 'hi@sincere.studio',
        //   'from' => 'contactform@ldaniel.eu',
        //   'replyTo' => $form->data('email'),
        //   'subject' => '[Sincere—Studio] New Message Received',
        ]);

        if (!$form->success()) { $code = 500; }

      }

      // Return code 200 on success.
      return response::json(['success' => $form->success(), 'errors' => $form->errors(), 'code' => $code]);
    }
  ],
  // XML sitemap
  [
    'pattern' => 'sitemap.xml',
    'action'  => function() {
      // All published pages, listed and unlisted (drafts are never included)
      $pages = site()->index();

      $xml = '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
      $xml .= '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . "\n";

      foreach ($pages as $page) {
        // Skip the error page and pages with the "noindex" toggle switched on
        if ($page->isErrorPage() || $page->noindex()->toBool()) continue;

        $xml .= '  <url>' . "\n";
        $xml .= '    <loc>' . esc($page->url(), 'xml') . '</loc>' . "\n";
        $xml .= '    <lastmod>' . $page->modified('c') . '</lastmod>' . "\n";
        $xml .= '  </url>' . "\n";
      }

      $xml .= '</urlset>' . "\n";

      return new Kirby\Http\Response($xml, 'application/xml');
    }
  ],
  // Old sitemap address
  [
    'pattern' => 'sitemap',
    'action'  => function() {
      return go('sitemap.xml', 301);
    }
  ],
  // Routing for Legacy SEO
  [
    'pattern' => 'work',
    'action'  => function() {
      return page('projects');
    }
  ],
  [
    'pattern' => 'work/(:any)',
    'action'  => function($uid) {
      return page('projects/' . $uid);
    }
  ],
  [
    'pattern' => 'cors',
    'action' => function () {
      // provide server-side CORS request path

      $url = get('url');

      if(strlen($url) > 0) {

        // Set Access Control Header
        // header("Access-Control-Allow-Origin: *");

        // Make request
        $json = file_get_contents($url);
        $data = json_decode($json, true);

        // Return response
        $json = ['status' => ['code' => 200, 'message' => 'OK'], 'response' => $data];

      } else {
        $json = ['status' => ['code' => 400, 'message' => 'No URL parameter found']];
      }

      return response::json($json);

    }
  ],
]);

return [
  'panel' =>[
    'install' => true
  ],
  'thathoff.git-content' => [
    'pull' => (strpos($_SERVER['HTTP_HOST'] ?? '', 'localhost') === false),
    'push' => (strpos($_SERVER['HTTP_HOST'] ?? '', 'localhost') === false),
    'commitMessage' => 'Content update via Panel',
  ],
];
