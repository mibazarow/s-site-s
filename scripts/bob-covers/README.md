# 3D-обложки категорий витрины

Сцены Bob-Pipe для обложек блока «Выберите раздел» на главной.
Рендер: `bob-metal eval --render <имя>.png --out <имя>.glb <имя>.pipe`
(бинарник: ~/Documents/hdd_camouf_ru/MY_PET_PROJECTS/MINE_PROGRAMMS/bob/target/bob-metal).
Результат конвертируется в webp и кладётся в public/assets/img/categories/<slug-категории>.webp
(вне git, едет rsync-деплоем). Цвета в сценах — linear (sRGB палитры конвертированы).
