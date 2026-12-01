<?php

include 'config.php';

$dirload  = 'load/';
$file_ext = array('.gif', '.jpg', '.jpeg', '.png');

$hst  = isset($_SERVER['HTTP_HOST']) ? $_SERVER['HTTP_HOST'] : 'localhost';
$self = isset($_SERVER['PHP_SELF']) ? $_SERVER['PHP_SELF'] : '/uploader.php';
$furl = str_replace('uploader.php', '', 'http://' . $hst . $self);

if (!is_dir($dirload)) {die('Error: The directory <b>' . htmlspecialchars($dirload, ENT_QUOTES, 'UTF-8') . '</b> doesn\'t exist!');}
if (!is_writable($dirload)) {die('Error: The directory <b>' . htmlspecialchars($dirload, ENT_QUOTES, 'UTF-8') . '</b> is NOT writable!');}

// Функция проверки пользователя
function is_user() {
	$uf_path = 'datan/usersdat.php';

	if (!is_readable($uf_path)) {return 0;}

	$cname = isset($_COOKIE['cname']) ? $_COOKIE['cname'] : '';
	$cpassreg = isset($_COOKIE['cpassreg']) ? $_COOKIE['cpassreg'] : '';

	if ($cname === '' || $cpassreg === '') {return 0;}

	$uf = file($uf_path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);

	for ($i = 1; $i < count($uf); $i++) {
		$pu = explode('|', trim($uf[$i]));
		if (isset($pu[0], $pu[1]) && $pu[0] === $cname && md5($pu[1]) === $cpassreg) {return $pu[0];}
	}
	return 0;
}

$user = is_user();
$max_mb = $max_upfile_size / 1048576; // 1024 * 1024 = 1 Мб

if (isset($_POST['upload_form']) && $uploader == 1 && $user)
{
	echo '<div style="font-size:13px;font-family:arial,sans-serif;"><h3>Результат загрузки</h3>';

	for ($i = 1; $i <= $max_files; $i++)
	{
		$field = 'file' . $i;

		if (!isset($_FILES[$field]) || !is_uploaded_file($_FILES[$field]['tmp_name'])) {echo '#' . $i . ': Не выбран<br><br>'; continue;}

		$file_name = $_FILES[$field]['name'];

		// Очищаем имя от опасных символов пути и заменяем пробелы на _
		$file_name = basename($file_name);
		$file_name = str_replace(' ', '_', $file_name);
		$file_tmp  = $_FILES[$field]['tmp_name'];
		$file_size = (int)$_FILES[$field]['size'];

		$ext = strtolower(strrchr($file_name, '.'));

		if ($ext === false || !in_array($ext, $file_ext, true)) {echo '#' . $i . ': Загружаемый файл <b>' . htmlspecialchars($file_name, ENT_QUOTES, 'UTF-8') . '</b> не является картинкой<br><br>'; continue;}

		// Проверка что это реально изображение
		$img_info = @getimagesize($file_tmp);

		if ($img_info === false) {echo '#' . $i . ': Файл <b>' . htmlspecialchars($file_name, ENT_QUOTES, 'UTF-8') . '</b> повреждён или не является изображением<br><br>'; continue;}

		if ($file_size > $max_upfile_size) {echo '#' . $i . ': Файл <b>' . htmlspecialchars($file_name, ENT_QUOTES, 'UTF-8') . '</b> превышает <b>' . round($max_mb, 2) . '</b> Мб<br><br>'; continue;}

		$target_path = $dirload . $file_name;

		if (file_exists($target_path)) {echo '#' . $i . ': Файл <b>' . htmlspecialchars($file_name, ENT_QUOTES, 'UTF-8') . '</b> уже есть<br><br>'; continue;}

		if (move_uploaded_file($file_tmp, $target_path))
		{
			$bbcode = '[img]' . $furl . $dirload . $file_name . '[/img]';
			$bbcode_safe = htmlspecialchars($bbcode, ENT_QUOTES, 'UTF-8');
			echo '#' . $i . ': <input type="text" size="150" style="width:100%" value="' . $bbcode_safe . '" id="url' . $i . '" readonly> ' . '<button type="button" onclick="var copyText=document.getElementById(\'url' . $i . '\');copyText.select();document.execCommand(\'copy\');">Копировать в буфер</button><br><br>';
		} else {
			echo '#' . $i . ': Ошибка загрузки!<br><br>';
		}
	}
	echo '<br><br><center>[<a href="./uploader.php">Загрузить ещё</a>] &nbsp; &nbsp; &nbsp; [<a href="#" onclick="self.close(); return false;">Закрыть окно</a>]</center><br></div>';
} else {
	if ($uploader == 0)
	{
		echo '<center><br><br><br><br><br><span style="font-size:13px;font-family:tahoma,sans-serif;"><b>Загрузка файлов отключена!</b><br><br><br>[<a href="#" onclick="self.close(); return false;">Закрыть окно</a>]</span></center>';
	} elseif ($user) {
		echo '<div style="font-size:13px;font-family:arial,sans-serif;">Макс. размер файла ' . round($max_mb, 2) . ' Мб<br><br>';
		echo '<form method="post" action="' . htmlspecialchars($self, ENT_QUOTES, 'UTF-8') . '" enctype="multipart/form-data">';

		for ($i = 1; $i <= $max_files; $i++)
		{
			echo '#' . $i . ': <input type="file" name="file' . $i . '"><br><br>';
		}
		echo '<input type="hidden" name="MAX_FILE_SIZE" value="' . (int)$max_upfile_size . '">';
		echo '<input type="submit" name="upload_form" value="Загрузить"></form><br>';
		echo '<center>[<a href="#" onclick="self.close(); return false;">Закрыть окно</a>]</center><br></div>';
	} else {
		echo '<center><br><br><br><br><br><span style="font-size:13px;font-family:tahoma,sans-serif;"><b>Доступ запрещён!</b></span></center>';
	}
}
?>