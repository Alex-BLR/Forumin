<?php
/*******************************************************
LP Download Counter v1.0 release (v1.0.3)
© 2004 Leviathan Poductions Media http://www.lpmedia.tk
© 2004 Chris Archer http://www.gsinclair.nm.ru

Usage:
download.php?file=file.ext (Download file.ext)

download.php?filecnt=file.ext
HTML: <script src="http://site.ru/download.php?filecnt=file.zip"></script>
Genrate JavaScript file, that inserts number of downloads file.ext
*******************************************************/
//error_reporting(E_ALL);

include "config.php";

$data = "$filedir/download.dat"; // Файл статистики
$jscript = "application/javascript; charset=utf-8";

//Установка часового пояса (пример 'Europe/Moscow', 'Europe/Minsk', 'Etc/GMT-3')
//if (function_exists('date_default_timezone_set')) {@date_default_timezone_set('Europe/Moscow');}
//$date = date('d.m.Y');
//$time = date('H:i:s');

//Дата и время
$timestamp = time() + 3600 * (float)$timezone;
$date = gmdate('d.m.Y', $timestamp);
$time = gmdate('H:i:s', $timestamp);

// Очистка строк
function replacer($text) {
	$text = str_replace(array("|", ">", "<", "\"", "'", "`", "\n", "\r", "\t", "\0"), '', (string)$text);
	$text = preg_replace('/\s{2,}/', ' ', $text);
	return trim($text);
}

// Безопасная очистка имени файла (защита от Path Traversal ../ и слэшей)
function cleanFilename($filename) {
	$filename = basename((string)$filename);
	// Убираем управляющие символы и разделитель базы
	$filename = str_replace(array("|", "\0", "\n", "\r", ".."), '', $filename);
	return trim($filename);
}

// IP-адрес
function getIpAddress() {
	$ip = isset($_SERVER['REMOTE_ADDR']) ? $_SERVER['REMOTE_ADDR'] : '0.0.0.0';

	// Если используется Cloudflare или прокси, можно раскомментировать проверку HTTP_X_REAL_IP, но только если сервер сам ее перезаписывает
	if (filter_var($ip, FILTER_VALIDATE_IP)) {return $ip;}
	return '0.0.0.0';
}

// Функция вывода ошибок
function ErrMess($mess) {
	header("HTTP/1.1 404 Not Found");
	die("<h3>Downloader Error</h3><p>" . htmlspecialchars($mess, ENT_QUOTES, 'UTF-8') . "</p><i>LP Download Counter (Updated)</i>");
}

//////////////////////////////// Скачивание файла
if (isset($_GET['file'])) {
	$filename = cleanFilename($_GET['file']);
	$filepath = "$filedir/$filename";

	// Запрещаем скачивать сам файл статистики и проверяем существование файла
	if ($filename === '' || $filename === basename($data) || !is_file($filepath)) {ErrMess("File not found!");}

	// Открываем файл статистики в режиме чтения/записи (создастся, если нет)
	$fp = @fopen($data, "c+");
	if (!$fp) {ErrMess("Can't open statistics file!");}

	// Ставим блокировку ДО чтения чтобы избежать потери данных при одновременных кликах
	if (flock($fp, LOCK_EX)) {
		$lines = array();
		while (($line = fgets($fp)) !== false) {
			$line = rtrim($line, "\r\n");
			if ($line !== '') {$lines[] = $line;}
		}
		$realip = getIpAddress();
		$host = replacer(@gethostbyaddr($realip)); //gethostbyaddr может тормозить скачивание на 2-5 сек, можно заменить на $host = $realip;
		$hr = isset($_SERVER['HTTP_REFERER']) ? replacer($_SERVER['HTTP_REFERER']) : '';
		$hua = isset($_SERVER['HTTP_USER_AGENT']) ? replacer($_SERVER['HTTP_USER_AGENT']) : '';

		$found = false;
		foreach ($lines as $i => $tmpstr) {
			$parts = explode("|", $tmpstr);
			$tmpfn = isset($parts[0]) ? $parts[0] : '';
			$filestat = isset($parts[1]) ? (int)$parts[1] : 0;

			if ($filename === $tmpfn) {
				$filestat++;
				$lines[$i] = "$filename|$filestat|$date в $time|$realip|$host|$hr|$hua";
				$found = true;
				break;
			}
		}
		if (!$found) {$lines[] = "$filename|1|$date в $time|$realip|$host|$hr|$hua";}

		// Очищаем файл и записываем обновленные данные
		ftruncate($fp, 0);
		rewind($fp);
		fwrite($fp, implode("\r\n", $lines) . "\r\n");
		fflush($fp);
		flock($fp, LOCK_UN);
	}
	fclose($fp);

	// Редирект на файл (кодируем пробелы и спецсимволы в имени файла для корректного URL)
	$safeUrlPath = rtrim($storagepath, '/') . '/' . rawurlencode($filename);
	header("Location: $safeUrlPath");
	exit;
}

//////////////////////////////// Вывод счетчика
if (isset($_GET['filecnt'])) {
	$filename = cleanFilename($_GET['filecnt']);
	header("Content-Type: $jscript");

	if ($filename === '' || !is_file($data) || !is_readable($data)) {echo "document.write('0');"; exit;}

	$fp = @fopen($data, "r");
	if (!$fp) {echo "document.write('0');"; exit;}

	$count = 0;

	// Разделяемая блокировка для безопасного чтения во время записи
	if (flock($fp, LOCK_SH)) {
		while (($line = fgets($fp)) !== false) {
			$parts = explode("|", rtrim($line, "\r\n"));
			if (isset($parts[0]) && $parts[0] === $filename) {$count = isset($parts[1]) ? (int)$parts[1] : 0; break;}
		}
		flock($fp, LOCK_UN);
	}
	fclose($fp);

	// Безопасный вывод числа в JS
	echo "document.write(" . json_encode((string)$count) . ");";
	exit;
}
ErrMess("No files to download!");
?>