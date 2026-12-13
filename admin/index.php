<?php
// Админка: ?p=страница, действия — POST с полем do.
require __DIR__ . '/../lib/bootstrap.php';

$canonical = admin_canonical_url(
    isset($_SERVER['REQUEST_URI']) ? (string) $_SERVER['REQUEST_URI'] : '',
    isset($_SERVER['SCRIPT_NAME']) ? (string) $_SERVER['SCRIPT_NAME'] : ''
);
if ($canonical !== null) {
    header('Location: ' . $canonical, true, 301);
    exit;
}

header('Content-Type: text/html; charset=utf-8');
header('X-Frame-Options: DENY');
header('Cache-Control: no-store');

try {
    $db = app_db();
} catch (AppError $e) {
    app_fail_page($e->getMessage());
    exit;
}

admin_session_start();
$now = app_now();
$method = isset($_SERVER['REQUEST_METHOD']) ? $_SERVER['REQUEST_METHOD'] : 'GET';
$page = isset($_GET['p']) ? (string) $_GET['p'] : 'services';
$do = $method === 'POST' && isset($_POST['do']) ? (string) $_POST['do'] : '';

function admin_redirect(string $query = ''): void
{
    header('Location: ./' . ($query !== '' ? '?' . $query : ''));
    exit;
}

function post_str(string $key): string
{
    return isset($_POST[$key]) && is_string($_POST[$key]) ? $_POST[$key] : '';
}

// Цвет из формы палитры: готовый из набора или «Свой цвет».
function post_color(): string
{
    return post_str('preset') === 'custom' ? post_str('custom') : post_str('preset');
}

function post_int(string $key): int
{
    $v = post_str($key);
    return preg_match('/^[1-9][0-9]{0,17}$/', $v) ? (int) $v : 0;
}

if ($method === 'POST' && !$_POST && $page === 'import' && !empty($_SERVER['CONTENT_LENGTH'])) {
    $_SESSION['import_error'] = 'Файл больше 2 МБ';
    admin_redirect('p=import');
}

if ($method === 'POST' && !csrf_verify(isset($_POST['csrf']) && is_string($_POST['csrf']) ? $_POST['csrf'] : null)) {
    admin_flash('Страница устарела — попробуйте ещё раз.');
    admin_redirect(isset($_SERVER['QUERY_STRING']) ? (string) $_SERVER['QUERY_STRING'] : '');
}

// ---------- Первый вход: задать пароль ----------
if (!auth_is_setup($db)) {
    $error = null;
    if ($do === 'setup') {
        try {
            if (post_str('password') !== post_str('password2')) {
                throw new AppError('Пароли не совпадают', 'password_mismatch');
            }
            auth_setup($db, post_str('password'));
            admin_login();
            admin_flash('Пароль задан. Теперь можно добавлять службы.');
            admin_redirect();
        } catch (AppError $e) {
            $error = $e->getMessage();
        }
    }
    admin_render('setup', ['error' => $error]);
    exit;
}

// ---------- Вход ----------
if (!admin_is_logged_in()) {
    $error = null;
    if ($do === 'login') {
        if (auth_check_password($db, post_str('password'))) {
            admin_login();
            admin_redirect(isset($_SERVER['QUERY_STRING']) ? (string) $_SERVER['QUERY_STRING'] : '');
        }
        sleep(1);
        $error = 'Неверный пароль';
    }
    admin_render('login', ['error' => $error]);
    exit;
}

stats_mark_admin_browser();

// ---------- Действия ----------
if ($do === 'logout') {
    admin_logout();
    admin_redirect();
}

if ($do === 'backup') {
    $path = app_config()['db_path'];
    $db->query('PRAGMA wal_checkpoint(FULL)');
    header('Content-Type: application/octet-stream');
    header('Content-Disposition: attachment; filename="raspisanie-' . $now->format('Y-m-d') . '.sqlite"');
    header('Content-Length: ' . filesize($path));
    readfile($path);
    exit;
}

if ($page === 'import' && isset($_GET['do']) && $_GET['do'] === 'template') {
    $rows = import_template_rows($db, $now);
    if (xlsx_available()) {
        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment; filename="obrazec-raspisaniya.xlsx"');
        echo xlsx_build($rows, [12, 8, 26, 40, 22]);
    } else {
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="obrazec-raspisaniya.csv"');
        echo import_template_csv($rows);
    }
    exit;
}

$form = null;
$formError = null;
$annForm = null;
$annError = null;
if ($do !== '') {
    $back = '';
    $in = [
        'date' => post_str('date'),
        'time' => post_str('time'),
        'title' => post_str('title'),
        'note' => post_str('note'),
        'color_id' => post_str('color_id'),
    ];
    try {
        switch ($do) {
            case 'service_save':
                $id = post_int('id');
                if ($id) {
                    service_update($db, $id, $in);
                    admin_flash('Служба сохранена');
                    admin_redirect('p=service&id=' . $id);
                }
                $ids = service_create($db, $in, post_int('repeat'));
                admin_flash(count($ids) === 1 ? 'Служба добавлена' : 'Создано служб: ' . count($ids));
                admin_redirect();
                break;

            case 'service_delete':
                service_delete($db, post_int('id'));
                admin_flash('Служба удалена');
                admin_redirect();
                break;

            case 'mark':
                $serviceId = post_int('service_id');
                $back = 'p=service&id=' . $serviceId;
                $personId = post_int('person_id');
                if (!$personId) {
                    throw new AppError('Выберите алтарника из списка', 'person_required');
                }
                attendance_set($db, $serviceId, $personId, true, $now, true);
                admin_flash('Отметка поставлена');
                admin_redirect($back);
                break;

            case 'unmark':
                $serviceId = post_int('service_id');
                $back = 'p=service&id=' . $serviceId;
                attendance_set($db, $serviceId, post_int('person_id'), false, $now, true);
                admin_flash('Отметка убрана');
                admin_redirect($back);
                break;

            case 'person_rename':
                $back = 'p=people';
                person_rename($db, post_int('id'), post_str('name'));
                admin_flash('Имя изменено');
                admin_redirect($back);
                break;

            case 'person_merge':
                $back = 'p=people';
                person_merge($db, post_int('id'), post_int('into_id'));
                admin_flash('Алтарники объединены');
                admin_redirect($back);
                break;

            case 'person_delete':
                $back = 'p=people';
                person_delete($db, post_int('id'));
                admin_flash('Алтарник удалён');
                admin_redirect($back);
                break;

            case 'person_add':
                $back = 'p=people';
                person_create($db, post_str('name'));
                admin_flash('Алтарник добавлен');
                admin_redirect($back);
                break;

            case 'announcement_save':
                $back = 'p=announcements';
                $annId = post_int('id');
                $annIn = ['title' => post_str('title'), 'body' => post_str('body'), 'show_until' => post_str('show_until')];
                if ($annId) {
                    announcement_update($db, $annId, $annIn, $now);
                    admin_flash('Объявление сохранено');
                } else {
                    announcement_create($db, $annIn, $now);
                    admin_flash('Объявление опубликовано');
                }
                admin_redirect($back);
                break;

            case 'announcement_delete':
                $back = 'p=announcements';
                announcement_delete($db, post_int('id'));
                admin_flash('Объявление удалено');
                admin_redirect($back);
                break;

            case 'color_add':
                $back = 'p=colors';
                service_color_add($db, post_str('name'), post_color());
                admin_flash('Цвет добавлен');
                admin_redirect($back);
                break;

            case 'color_update':
                $back = 'p=colors';
                service_color_update($db, post_int('id'), post_str('name'), post_color());
                admin_flash('Цвет сохранён');
                admin_redirect($back);
                break;

            case 'color_delete':
                $back = 'p=colors';
                $lost = service_color_delete($db, post_int('id'));
                admin_flash('Цвет удалён' . ($lost ? '. Служб без подсветки: ' . $lost : ''));
                admin_redirect($back);
                break;

            case 'type_add':
                $back = 'p=types';
                service_type_add($db, post_str('name'), post_str('default_time'));
                admin_flash('Вид службы добавлен');
                admin_redirect($back);
                break;

            case 'type_rename':
                $back = 'p=types';
                service_type_rename($db, post_int('id'), post_str('name'));
                admin_flash('Вид службы переименован');
                admin_redirect($back);
                break;

            case 'type_time':
                $back = 'p=types';
                service_type_set_default_time($db, post_int('id'), post_str('default_time'));
                admin_flash(post_str('default_time') === '' ? 'Время по умолчанию убрано' : 'Время по умолчанию сохранено');
                admin_redirect($back);
                break;

            case 'type_delete':
                $back = 'p=types';
                service_type_delete($db, post_int('id'));
                admin_flash('Вид службы удалён из списка');
                admin_redirect($back);
                break;

            case 'import_check':
                $back = 'p=import';
                unset($_SESSION['import_check']);
                $file = isset($_FILES['file']) && is_array($_FILES['file']) ? $_FILES['file'] : null;
                $uploadError = $file !== null && is_int($file['error']) ? $file['error'] : UPLOAD_ERR_NO_FILE;
                if ($file !== null && !is_int($file['error'])) {
                    throw new AppError('Файл не загрузился, попробуйте ещё раз', 'upload_failed');
                }
                if ($uploadError === UPLOAD_ERR_NO_FILE) {
                    throw new AppError('Выберите файл', 'file_required');
                }
                if ($uploadError === UPLOAD_ERR_INI_SIZE || $uploadError === UPLOAD_ERR_FORM_SIZE
                    || ($uploadError === UPLOAD_ERR_OK && (int) $file['size'] > 2 * 1024 * 1024)) {
                    throw new AppError('Файл больше 2 МБ', 'file_too_big');
                }
                if ($uploadError !== UPLOAD_ERR_OK || !is_uploaded_file((string) $file['tmp_name'])) {
                    throw new AppError('Файл не загрузился, попробуйте ещё раз', 'upload_failed');
                }
                $name = (string) $file['name'];
                $result = import_check($db, table_read_file((string) $file['tmp_name'], $name), $now);
                $_SESSION['import_check'] = import_pending_create($result, $name, $now);
                admin_redirect($back);
                break;

            case 'import_apply':
                $back = 'p=import';
                // Добавляем именно ту проверку, что была на экране, и не старше часа.
                $rows = import_pending_rows(isset($_SESSION['import_check']) ? $_SESSION['import_check'] : null, post_str('check_id'), $now);
                unset($_SESSION['import_check']);
                $res = import_apply($db, $rows);
                admin_flash('Добавлено служб: ' . $res['added']
                    . ($res['skipped'] ? ', пропущено: ' . $res['skipped'] . ' — уже были на сайте' : ''));
                admin_redirect();
                break;

            case 'import_cancel':
                unset($_SESSION['import_check']);
                admin_redirect('p=import');
                break;

            case 'password':
                $back = 'p=settings';
                if (post_str('new') !== post_str('new2')) {
                    throw new AppError('Новые пароли не совпадают', 'password_mismatch');
                }
                auth_change_password($db, post_str('old'), post_str('new'));
                admin_flash('Пароль изменён');
                admin_redirect($back);
                break;

            default:
                throw new AppError('Неизвестное действие', 'unknown_action');
        }
    } catch (AppError $e) {
        if (strpos($do, 'import_') === 0) {
            $_SESSION['import_error'] = $e->getMessage();
            admin_redirect('p=import');
        }
        if ($do === 'announcement_save') {
            // Ошибка формы объявления — показать на форме, введённое сохранить.
            $annError = $e->getMessage();
            $annForm = ['id' => post_int('id'), 'title' => post_str('title'), 'body' => post_str('body'), 'show_until' => post_str('show_until')];
            $page = $annForm['id'] ? 'announcement_edit' : 'announcements';
        } elseif ($do !== 'service_save') {
            admin_flash($e->getMessage());
            admin_redirect($back);
        }
        if ($do === 'service_save') {
            $formError = $e->getMessage();
            $form = $in + ['id' => post_int('id'), 'repeat' => post_int('repeat') ?: 1];
            $page = $form['id'] ? 'service_edit' : 'service_new';
        }
    }
}

// ---------- Страницы ----------
function admin_valid_day(string $day): bool
{
    $d = DateTime::createFromFormat('!Y-m-d', $day);
    return $d !== false && $d->format('Y-m-d') === $day;
}

// Службы → дни: [['day' => 'Y-m-d', 'label' => 'Воскресенье, 22 ноября', 'relative' => 'Завтра', 'services' => [...]], ...]
function admin_group_by_day(array $services, DateTimeImmutable $now): array
{
    $days = [];
    foreach ($services as $s) {
        $f = format_service_date($s['starts_at']);
        if (!isset($days[$f['day']])) {
            $year = substr($f['day'], 0, 4);
            $days[$f['day']] = [
                'day' => $f['day'],
                'label' => $f['day_label'] . ($year !== $now->format('Y') ? ' ' . $year : ''),
                'relative' => format_relative_day($f['day'], $now),
                'services' => [],
            ];
        }
        $days[$f['day']]['services'][] = $s + ['time_label' => $f['time_label']];
    }
    return array_values($days);
}

function admin_date_label(string $startsAt, DateTimeImmutable $now): string
{
    $labels = format_service_date($startsAt);
    $year = substr($startsAt, 0, 4);
    return $labels['date_label'] . ($year !== $now->format('Y') ? ' ' . $year : '') . ' · ' . $labels['time_label'];
}

switch ($page) {
    case 'service_new':
    case 'service_edit':
        $id = isset($_GET['id']) ? (int) $_GET['id'] : 0;
        if ($form === null) {
            $prefill = isset($_GET['date']) ? (string) $_GET['date'] : '';
            $form = ['id' => 0, 'date' => admin_valid_day($prefill) ? $prefill : '', 'time' => '', 'title' => '', 'note' => '', 'color_id' => '', 'repeat' => 1];
            if ($page === 'service_edit') {
                $service = service_get($db, $id);
                if ($service === null) {
                    admin_flash('Служба не найдена — возможно, её удалили');
                    admin_redirect();
                }
                $form = [
                    'id' => $service['id'],
                    'date' => substr($service['starts_at'], 0, 10),
                    'time' => substr($service['starts_at'], 11, 5),
                    'title' => $service['title'],
                    'note' => $service['note'],
                    'color_id' => $service['color'] ? (string) $service['color']['id'] : '',
                    'repeat' => 1,
                ];
            }
        }
        $typeList = service_type_list($db);
        admin_render('service_form', [
            'form' => $form,
            'error' => $formError,
            'types' => array_column($typeList, 'name'),
            'typeTimes' => array_column($typeList, 'default_time', 'name'),
            'colors' => service_color_list($db),
        ]);
        break;

    case 'service':
        $service = service_get($db, isset($_GET['id']) ? (int) $_GET['id'] : 0);
        if ($service === null) {
            admin_flash('Служба не найдена — возможно, её удалили');
            admin_redirect();
        }
        $marked = array_column($service['attendees'], 'id');
        $others = array_values(array_filter(person_list($db), function ($p) use ($marked) {
            return !in_array($p['id'], $marked, true);
        }));
        admin_render('service', ['service' => $service, 'others' => $others, 'hasPeople' => count($marked) + count($others) > 0, 'now' => $now]);
        break;

    case 'people':
        admin_render('people', ['people' => person_list($db)]);
        break;

    case 'types':
        admin_render('types', ['types' => service_type_list($db)]);
        break;

    case 'announcements':
        $isNewForm = $annForm !== null && !$annForm['id'];
        admin_render('announcements', [
            'items' => announcement_list_all($db, $now),
            'form' => $isNewForm ? $annForm : ['id' => 0, 'title' => '', 'body' => '', 'show_until' => ''],
            'error' => $isNewForm ? $annError : null,
        ]);
        break;

    case 'announcement_edit':
        if ($annForm === null) {
            $ann = announcement_get($db, isset($_GET['id']) ? (int) $_GET['id'] : 0);
            if ($ann === null) {
                admin_flash('Объявление не найдено — возможно, его удалили');
                admin_redirect('p=announcements');
            }
            $annForm = ['id' => $ann['id'], 'title' => $ann['title'], 'body' => $ann['body'], 'show_until' => $ann['show_until']];
        }
        admin_render('announcement_form', ['form' => $annForm, 'error' => $annError]);
        break;

    case 'colors':
        admin_render('colors', ['colors' => service_color_list($db), 'presets' => SERVICE_COLOR_PRESETS]);
        break;

    case 'settings':
        admin_render('settings', []);
        break;

    case 'stats':
        $period = stats_period(isset($_GET['period']) ? (string) $_GET['period'] : '');
        admin_render('stats', ['stats' => stats_summary($db, $now, $period)]);
        break;

    case 'import':
        $importError = isset($_SESSION['import_error']) ? (string) $_SESSION['import_error'] : null;
        unset($_SESSION['import_error']);
        if (isset($_SESSION['import_check']) && !import_pending_is_fresh($_SESSION['import_check'], $now)) {
            unset($_SESSION['import_check']); // забытая проверка старше часа не показывается
        }
        admin_render('import', [
            'types' => service_type_list($db),
            'colors' => service_color_list($db),
            'colorHex' => array_column(service_color_list($db), 'color', 'id'),
            'hasZip' => xlsx_available(),
            'error' => $importError,
            'pending' => isset($_SESSION['import_check']) ? $_SESSION['import_check'] : null,
        ]);
        break;

    default:
        $past = isset($_GET['tab']) && $_GET['tab'] === 'past';
        admin_render('services', [
            'past' => $past,
            'days' => admin_group_by_day($past ? service_list_past($db, $now) : service_list_upcoming($db, $now), $now),
        ]);
}
