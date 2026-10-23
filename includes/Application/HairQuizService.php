<?php
/**
 * Hair quiz pilot: /hair-quiz/ (guest-accessible).
 *
 * The result comes from the plain scoring rules in RULES below. Every point
 * can be traced to an answer, and the page says so. It is guidance from what
 * the visitor reported, not an analysis of their hair: it never names a hair
 * type or porosity and never produces a score or "health" rating.
 *
 * Guests get the top focus area; the full guidance is returned only to a
 * signed-in member, decided on the server. Nothing is stored.
 *
 * DRAFT COPY: questions and guidance wording need Winston's approval.
 *
 * @package Myavana\Next\Application
 */

namespace Myavana\Next\Application;

use Myavana\Next\Core\Analytics;
use Myavana\Next\Core\LaunchScope;

if (!defined('ABSPATH')) {
    exit;
}

class HairQuizService {
    private const SLUG = 'hair-quiz';
    private const REWRITE_VERSION = '1';

    /** Focus areas, in tie-break order. */
    private const FOCUS = [
        'moisture' => [
            'title' => 'Moisture',
            'summary' => 'Your answers point to hair that loses moisture quickly or feels dry.',
            'tips' => [
                'Wash on a steady schedule and follow with a water-based leave-in while hair is still damp.',
                'Seal with a light oil or butter after, rather than applying it on dry hair.',
                'Keep a note of how your hair feels 24 hours after wash day, so you can see what helps.',
            ],
        ],
        'strength' => [
            'title' => 'Strength and breakage',
            'summary' => 'Your answers point to breakage or heat and chemical wear.',
            'tips' => [
                'Detangle gently from the ends up and avoid combing when hair is fully dry.',
                'Give heat and chemical services more time between sessions, and note the date of each.',
                'Photograph your ends monthly. Short snapped pieces are easier to spot in a timeline than in memory.',
            ],
        ],
        'scalp' => [
            'title' => 'Scalp and growth',
            'summary' => 'Your answers point to scalp comfort and buildup.',
            'tips' => [
                'Cleanse the scalp itself on wash day, not only the lengths.',
                'Note when itching or flaking shows up, and what you used the day before.',
                'If the scalp stays itchy, sore or flaky, see a qualified professional.',
            ],
        ],
        'steady' => [
            'title' => 'Keep it steady',
            'summary' => 'Nothing you told us stands out as a problem.',
            'tips' => [
                'Keep logging wash days so you can spot changes early.',
                'Set one small goal, such as length or softness, and check it monthly.',
            ],
        ],
    ];

    /**
     * Questions and the points each option adds. The page lists these rules, so
     * visitors can see exactly why they got their result.
     */
    private const RULES = [
        ['id' => 'feel', 'q' => 'An hour after washing, with no product, how does your hair feel?', 'options' => [
            ['t' => 'Tight, dry or rough', 'p' => ['moisture' => 2]],
            ['t' => 'Soft and balanced', 'p' => []],
            ['t' => 'Soft but frizzy', 'p' => ['moisture' => 1]],
            ['t' => 'Greasy or limp at the roots', 'p' => ['scalp' => 1]],
        ]],
        ['id' => 'dry_again', 'q' => 'After you wet your hair, how soon does it feel dry again?', 'options' => [
            ['t' => 'Within a couple of hours', 'p' => ['moisture' => 2]],
            ['t' => 'Later the same day', 'p' => ['moisture' => 1]],
            ['t' => 'Not until the next day', 'p' => []],
        ]],
        ['id' => 'breakage', 'q' => 'How often do you see short snapped pieces?', 'options' => [
            ['t' => 'Rarely or never', 'p' => []],
            ['t' => 'Sometimes', 'p' => ['strength' => 1]],
            ['t' => 'Often', 'p' => ['strength' => 2]],
        ]],
        ['id' => 'processing', 'q' => 'How often does your hair get heat or chemical treatment (flat iron, colour, relaxer)?', 'options' => [
            ['t' => 'Never', 'p' => []],
            ['t' => 'A few times a year', 'p' => ['strength' => 1]],
            ['t' => 'Monthly or more', 'p' => ['strength' => 2]],
        ]],
        ['id' => 'scalp', 'q' => 'How is your scalp, day to day?', 'options' => [
            ['t' => 'Comfortable', 'p' => []],
            ['t' => 'Sometimes itchy, flaky or tender', 'p' => ['scalp' => 1]],
            ['t' => 'Often itchy, flaky or tender', 'p' => ['scalp' => 2]],
        ]],
        ['id' => 'goal', 'q' => 'What matters most to you right now?', 'options' => [
            ['t' => 'Keeping length', 'p' => ['strength' => 1]],
            ['t' => 'Softness and moisture', 'p' => ['moisture' => 1]],
            ['t' => 'A healthy scalp', 'p' => ['scalp' => 1]],
            ['t' => 'Just exploring', 'p' => []],
        ]],
    ];

    /** The quiz can be shipped switched off: define('MYAVANA_NEXT_QUIZ_DISABLED', true) in wp-config.php. */
    public static function enabled(): bool {
        return !(defined('MYAVANA_NEXT_QUIZ_DISABLED') && MYAVANA_NEXT_QUIZ_DISABLED);
    }

    public static function init(): void {
        if (!self::enabled()) {
            return;
        }
        add_action('init', [__CLASS__, 'registerRewrite']);
        add_filter('query_vars', static function ($vars) {
            $vars[] = 'myavana_quiz';
            return $vars;
        });
        add_action('template_redirect', [__CLASS__, 'maybeRender'], 0);
        add_action('rest_api_init', [__CLASS__, 'registerRoute']);
    }

    public static function url(): string {
        return home_url('/' . self::SLUG . '/');
    }

    public static function registerRewrite(): void {
        add_rewrite_rule('^' . self::SLUG . '/?$', 'index.php?myavana_quiz=1', 'top');
        if (get_option('myavana_next_quiz_rewrite_v') !== self::REWRITE_VERSION) {
            flush_rewrite_rules(false);
            update_option('myavana_next_quiz_rewrite_v', self::REWRITE_VERSION, true);
        }
    }

    public static function registerRoute(): void {
        register_rest_route('myavana/v1', '/quiz', [
            'methods' => 'POST',
            'callback' => [__CLASS__, 'handle'],
            'permission_callback' => '__return_true', // guests may take the quiz; the response is gated below
        ]);
    }

    /** Returns the scored result, or null if the answers aren't a complete, valid set. */
    public static function score(array $answers): ?array {
        $scores = ['moisture' => 0, 'strength' => 0, 'scalp' => 0];
        $why = [];
        foreach (self::RULES as $rule) {
            $idx = $answers[$rule['id']] ?? null;
            if (!is_int($idx) || !isset($rule['options'][$idx])) {
                return null;
            }
            foreach ($rule['options'][$idx]['p'] as $focus => $points) {
                $scores[$focus] += $points;
                $why[$focus][] = $rule['options'][$idx]['t'];
            }
        }
        $top = 'steady';
        $best = 0;
        foreach ($scores as $focus => $points) { // array order is the tie-break order
            if ($points > $best) {
                $best = $points;
                $top = $focus;
            }
        }
        return ['focus' => $top, 'scores' => $scores, 'why' => $why[$top] ?? []];
    }

    public static function handle(\WP_REST_Request $request) {
        $raw = $request->get_param('answers');
        $answers = [];
        foreach ((array) $raw as $k => $v) {
            $answers[sanitize_key((string) $k)] = is_numeric($v) ? (int) $v : null;
        }
        $result = self::score($answers);
        if ($result === null) {
            return new \WP_Error('quiz_incomplete', 'Please answer every question.', ['status' => 400]);
        }
        $f = self::FOCUS[$result['focus']];
        $out = [
            'focus' => $result['focus'],
            'title' => $f['title'],
            'summary' => $f['summary'],
            'because' => $result['why'],
            'unlocked' => false,
        ];
        if (is_user_logged_in()) {
            $out['unlocked'] = true;
            $out['tips'] = $f['tips'];
            $out['scores'] = $result['scores'];
            $out['hairAiUrl'] = LaunchScope::hairAiUrl('quiz_result');
        }
        return rest_ensure_response($out);
    }

    public static function maybeRender(): void {
        if (!get_query_var('myavana_quiz')) {
            return;
        }
        status_header(200);
        if (is_user_logged_in()) {
            nocache_headers();
        }
        header('Content-Type: text/html; charset=utf-8');
        self::page();
        exit;
    }

    private static function page(): void {
        $site = get_bloginfo('name') ?: 'MYAVANA';
        $title = 'Hair care quiz: where to focus first';
        $desc = 'Six quick questions about how your hair feels and behaves, and a plain-language note on where to focus first. Free, no sign-up to start.';
        $url = self::url();
        $logo = MYAVANA_NEXT_URL . 'assets/images/myavana-primary-logo.png';
        $loggedIn = is_user_logged_in();
        $questions = array_map(static function ($r) {
            return ['id' => $r['id'], 'q' => $r['q'], 'options' => array_column($r['options'], 't')];
        }, self::RULES);
        $config = [
            'questions' => $questions,
            'endpoint' => esc_url_raw(rest_url('myavana/v1/quiz')),
            'loggedIn' => $loggedIn,
            // Without a nonce WordPress treats the REST call as logged out. Only members get one,
            // and their copy of this page is never cached (see maybeRender).
            'nonce' => $loggedIn ? wp_create_nonce('wp_rest') : '',
            'signupUrl' => home_url('/#auth'),
            'analytics' => Analytics::clientConfig(),
        ];
        $rules = [];
        foreach (self::RULES as $r) {
            foreach ($r['options'] as $o) {
                foreach ($o['p'] as $focus => $pts) {
                    $rules[] = sprintf('"%s" adds %d to %s', $o['t'], $pts, self::FOCUS[$focus]['title']);
                }
            }
        }
        ?>
<!doctype html>
<html <?php language_attributes(); ?>>
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?php echo esc_html($title . ' · ' . $site); ?></title>
<meta name="description" content="<?php echo esc_attr($desc); ?>">
<link rel="canonical" href="<?php echo esc_url($url); ?>">
<meta name="robots" content="index,follow,max-image-preview:large">
<meta property="og:type" content="website">
<meta property="og:site_name" content="<?php echo esc_attr($site); ?>">
<meta property="og:title" content="<?php echo esc_attr($title); ?>">
<meta property="og:description" content="<?php echo esc_attr($desc); ?>">
<meta property="og:url" content="<?php echo esc_url($url); ?>">
<meta name="twitter:card" content="summary">
<meta name="twitter:title" content="<?php echo esc_attr($title); ?>">
<meta name="twitter:description" content="<?php echo esc_attr($desc); ?>">
<?php Analytics::renderScript(); ?>
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Archivo:wdth,wght@62..125,400;62..125,600;62..125,800&display=swap">
<style>
:root{--onyx:#222323;--coral:#e7a690;--rose:#9b5a49;--cream:#fdf8f5;--blush:#fce5d7;--line:#eadfd8}
*{box-sizing:border-box}
html,body{margin:0;background:var(--cream);color:var(--onyx);font-family:Archivo,"Helvetica Neue",Arial,sans-serif}
body{min-height:100vh;display:flex;flex-direction:column;align-items:center;padding:28px 16px 48px}
header{width:min(560px,100%);display:flex;justify-content:center;margin-bottom:22px}
header img{height:30px;width:auto}
main{width:min(560px,100%);background:#fff;border:1px solid var(--line);border-radius:28px;padding:26px;box-shadow:0 30px 80px rgba(80,40,30,.14)}
h1{margin:0 0 10px;font-size:clamp(24px,5vw,32px);font-stretch:125%;font-weight:800;line-height:1.05;text-transform:uppercase}
h2{margin:0 0 14px;font-size:20px;line-height:1.25}
p{line-height:1.6;color:#4d4747}
.progress{height:6px;background:var(--blush);border-radius:99px;margin:0 0 20px;overflow:hidden}
.progress i{display:block;height:100%;background:var(--coral);width:0;transition:width .25s}
.opt{display:block;width:100%;text-align:left;margin:0 0 10px;padding:14px 18px;border:1px solid var(--line);border-radius:16px;background:#fff;font:inherit;font-size:16px;cursor:pointer;min-height:48px}
.opt:hover,.opt:focus-visible{border-color:var(--coral);outline:none;box-shadow:0 0 0 3px var(--blush)}
.btn{display:inline-flex;align-items:center;justify-content:center;min-height:50px;padding:0 24px;border-radius:999px;background:var(--onyx);color:#fff;text-decoration:none;font:inherit;font-size:12.5px;font-weight:700;letter-spacing:.12em;text-transform:uppercase;border:0;cursor:pointer}
.btn.alt{background:#fff;color:var(--onyx);border:1px solid var(--line)}
.row{display:flex;flex-wrap:wrap;gap:10px;margin-top:18px}
.note{font-size:13px;color:#6b6262}
.because{margin:0 0 14px;padding:12px 14px;background:var(--cream);border-radius:14px;font-size:14px}
ul.tips{padding-left:20px;margin:0 0 6px}
ul.tips li{margin:0 0 8px;line-height:1.5}
.lock{padding:16px;border:1px dashed var(--coral);border-radius:16px;margin-top:14px}
details{margin-top:18px;font-size:13px;color:#6b6262}
@media (prefers-reduced-motion:reduce){.progress i{transition:none}}
footer{margin-top:22px;color:#8a807d;font-size:12.5px;text-align:center}
footer a{color:var(--rose)}
</style>
</head>
<body>
<header><a href="<?php echo esc_url(home_url('/')); ?>"><img src="<?php echo esc_url($logo); ?>" alt="MYAVANA"></a></header>
<main id="quiz" aria-live="polite">
    <h1><?php echo esc_html($title); ?></h1>
    <p><?php echo esc_html($desc); ?></p>
    <div class="row"><button class="btn" id="quiz-start" type="button">Start the quiz</button></div>
    <p class="note">This is guidance based on what you tell us. It is not an analysis of your hair.</p>
</main>
<details style="width:min(560px,100%)"><summary>How your result is worked out</summary>
    <p class="note">Each answer adds points to a focus area. The area with the most points is your result; ties go in this order: Moisture, Strength and breakage, Scalp and growth. Nothing is stored.</p>
    <ul class="note"><?php foreach ($rules as $r) { echo '<li>' . esc_html($r) . '</li>'; } ?></ul>
</details>
<footer><a href="<?php echo esc_url(home_url('/')); ?>">Back to Hair Journey</a> · <a href="<?php echo esc_url(home_url('/privacy/')); ?>">Privacy</a></footer>
<script>
window.myavanaNextData = { analytics: <?php echo wp_json_encode($config['analytics']); ?> };
window.MYAVANA_QUIZ = <?php echo wp_json_encode($config, JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP); ?>;
</script>
<script src="<?php echo esc_url(MYAVANA_NEXT_URL . 'assets/js/modules/track.js?ver=' . rawurlencode(MYAVANA_NEXT_VERSION)); ?>"></script>
<script src="<?php echo esc_url(MYAVANA_NEXT_URL . 'assets/js/modules/hair-quiz.js?ver=' . rawurlencode(MYAVANA_NEXT_VERSION)); ?>"></script>
</body>
</html>
        <?php
    }
}
