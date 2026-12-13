<?php declare(strict_types=1);
// Pola z danymi osobowymi i adresem (rejestracja, konto, panel admina). Wymaga zmiennych $form i $errors.
?>
<?= field('Imię', 'first_name', $form, $errors) ?>
<?= field('Nazwisko', 'last_name', $form, $errors) ?>
<?= field('Telefon (opcjonalnie)', 'phone', $form, $errors, 'tel') ?>
<?= field('Ulica i numer (można uzupełnić później)', 'street', $form, $errors) ?>
<?= field('Kod pocztowy', 'postal_code', $form, $errors) ?>
<?= field('Miasto', 'city', $form, $errors) ?>
