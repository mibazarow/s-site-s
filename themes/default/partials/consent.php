<?php
/**
 * Согласие на обработку персональных данных (SPEC решение 23).
 * Галка выключена по умолчанию; без неё форма не уходит (required + проверка в контроллере).
 * Назначение формы задаёт переменная $consent_purpose до подключения partial'а.
 *
 * @var string|null $consent_purpose
 */
?>
<label class="form-consent">
    <input type="checkbox" name="consent" value="1" required>
    <span>Я согласен(а) на обработку персональных данных для <?= e($consent_purpose ?? 'оформления заказа') ?></span>
</label>
<details class="form-consent__text">
    <summary>Текст согласия</summary>
    <p>Заполняя форму, я подтверждаю своё согласие на обработку моих персональных данных (имя, телефон,
        email, адрес доставки) оператором «<?= e(\Kernel\Modules\Main\Settings\Settings::getSetting('site_name', 'Магазин')) ?>».</p>
    <p>Цель обработки: оформление заказа, связь по его обработке и доставке.</p>
    <p>Срок обработки: до отзыва согласия или запроса на удаление. Согласие можно отозвать в любой момент:
        после отзыва оператор обезличивает или удаляет данные в срок, установленный законом.</p>
    <p>Полная политика обработки персональных данных:
        <a href="/stranica/politika-personalnyh-dannyh">/stranica/politika-personalnyh-dannyh</a></p>
</details>
