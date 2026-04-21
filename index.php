<?php
session_start();
$conn = new mysqli('localhost', 'root', '', 'marketplace');
$msg = $blad = '';
$strona = $_GET['strona'] ?? 'produkty';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $akcja = $_POST['akcja'] ?? '';

    if ($akcja === 'rejestracja') {
        $login = $_POST['login'];
        $email = $_POST['email'];
        $haslo = $_POST['haslo'];
        if ($conn->query("SELECT id FROM uzytkownicy WHERE login = '$login'")->num_rows) {
            $blad = 'Taki login juz istnieje.';
            $strona = 'rejestracja';
        } else {
            $conn->query("INSERT INTO uzytkownicy (login, haslo, email) VALUES ('$login', '$haslo', '$email')");
            $msg = 'Konto utworzone. Mozesz sie zalogowac.';
            $strona = 'logowanie';
        }
    }
    elseif ($akcja === 'logowanie') {
        $login = $_POST['login'];
        $haslo = $_POST['haslo'];
        $u = $conn->query("SELECT id, login FROM uzytkownicy WHERE login = '$login' AND haslo = '$haslo'")->fetch_assoc();
        if ($u) {
            $_SESSION['user_id'] = $u['id'];
            $_SESSION['login'] = $u['login'];
            $msg = 'Zalogowano pomyslnie.';
            $strona = 'produkty';
        } else {
            $blad = 'Nieprawidlowy login lub haslo.';
            $strona = 'logowanie';
        }
    }
    elseif ($akcja === 'dodaj_produkt' && isset($_SESSION['user_id'])) {
        $nazwa = $_POST['nazwa'];
        $opis = $_POST['opis'];
        $cena = $_POST['cena'];
        if ($nazwa === '' || $opis === '' || $cena <= 0) {
            $blad = 'Wypelnij poprawnie wszystkie pola.';
            $strona = 'dodaj';
        } else {
            $conn->query("INSERT INTO produkty (nazwa, opis, cena, user_id) VALUES ('$nazwa', '$opis', $cena, {$_SESSION['user_id']})");
            $msg = 'Produkt dodany.';
            $strona = 'produkty';
        }
    }
    elseif ($akcja === 'kup' && isset($_SESSION['user_id'])) {
        $pid = $_POST['produkt_id'];
        $p = $conn->query("SELECT user_id, status FROM produkty WHERE id = $pid")->fetch_assoc();
        if (!$p) {
            $blad = 'Produkt nie istnieje.';
        } elseif ($p['status'] === 'sprzedany') {
            $blad = 'Produkt jest juz sprzedany.';
        } elseif ($p['user_id'] == $_SESSION['user_id']) {
            $blad = 'Nie mozesz kupic wlasnego produktu.';
        } else {
            $conn->query("INSERT INTO zakupy (produkt_id, kupujacy_id) VALUES ($pid, {$_SESSION['user_id']})");
            $conn->query("UPDATE produkty SET status = 'sprzedany' WHERE id = $pid");
            $msg = 'Produkt kupiony.';
        }
        $strona = 'produkty';
    }
    elseif ($akcja === 'wyloguj') {
        $_SESSION = [];
        session_destroy();
        $msg = 'Wylogowano.';
        $strona = 'produkty';
    }
}

$zalogowany = isset($_SESSION['user_id']);
?>
<!DOCTYPE html>
<html lang="pl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Marketplace</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
<nav>
    <a href="?strona=produkty">Produkty</a>
    <a href="?strona=uzytkownicy">Uzytkownicy</a>
    <?php if ($zalogowany): ?>
        <a href="?strona=dodaj">Dodaj produkt</a>
        <span id="navUzytkownik">Zalogowany: <strong><?= $_SESSION['login'] ?></strong></span>
        <form method="post" style="display:inline"><input type="hidden" name="akcja" value="wyloguj"><button type="submit">Wyloguj</button></form>
    <?php else: ?>
        <a href="?strona=logowanie">Logowanie</a>
        <a href="?strona=rejestracja">Rejestracja</a>
    <?php endif; ?>
</nav>

<div class="kontener">
    <?php if ($msg): ?><p class="sukces"><?= $msg ?></p><?php endif; ?>
    <?php if ($blad): ?><p class="blad"><?= $blad ?></p><?php endif; ?>

    <?php if ($strona === 'logowanie' && !$zalogowany): ?>
        <h1>Logowanie</h1>
        <form method="post">
            <input type="hidden" name="akcja" value="logowanie">
            <label>Login:</label>
            <input type="text" name="login" required>
            <label>Haslo:</label>
            <input type="password" name="haslo" required>
            <button type="submit">Zaloguj sie</button>
        </form>
        <p>Nie masz konta? <a href="?strona=rejestracja">Zarejestruj sie</a></p>

    <?php elseif ($strona === 'rejestracja' && !$zalogowany): ?>
        <h1>Rejestracja</h1>
        <form method="post">
            <input type="hidden" name="akcja" value="rejestracja">
            <label>Login:</label>
            <input type="text" name="login" required>
            <label>Email:</label>
            <input type="email" name="email" required>
            <label>Haslo:</label>
            <input type="password" name="haslo" required>
            <button type="submit">Zarejestruj sie</button>
        </form>
        <p>Masz juz konto? <a href="?strona=logowanie">Zaloguj sie</a></p>

    <?php elseif ($strona === 'dodaj' && $zalogowany): ?>
        <h1>Dodaj produkt</h1>
        <form method="post" id="formProdukt" onsubmit="return walidujProdukt()">
            <input type="hidden" name="akcja" value="dodaj_produkt">
            <label>Nazwa produktu:</label>
            <input type="text" name="nazwa" id="prodNazwa" required>
            <label>Opis produktu:</label>
            <textarea name="opis" id="prodOpis" rows="4" required></textarea>
            <label>Cena (zl):</label>
            <input type="number" name="cena" id="prodCena" step="0.01" min="0.01" required>
            <button type="submit">Dodaj produkt</button>
        </form>

    <?php elseif ($strona === 'uzytkownicy'): ?>
        <h1>Lista uzytkownikow</h1>
        <?php $wynik = $conn->query('SELECT login, email FROM uzytkownicy ORDER BY id ASC'); ?>
        <?php if ($wynik->num_rows === 0): ?>
            <p>Brak zarejestrowanych uzytkownikow.</p>
        <?php else: ?>
            <table>
                <thead><tr><th>Login</th><th>Email</th></tr></thead>
                <tbody>
                <?php while ($u = $wynik->fetch_assoc()): ?>
                    <tr><td><?= $u['login'] ?></td><td><?= $u['email'] ?></td></tr>
                <?php endwhile; ?>
                </tbody>
            </table>
        <?php endif; ?>

    <?php else: ?>
        <h1>Lista produktow</h1>
        <?php $wynik = $conn->query('SELECT produkty.*, uzytkownicy.login AS autor FROM produkty JOIN uzytkownicy ON produkty.user_id = uzytkownicy.id ORDER BY produkty.data_dodania DESC'); ?>
        <?php if ($wynik->num_rows === 0): ?>
            <p>Brak produktow.</p>
        <?php else: ?>
            <table>
                <thead>
                    <tr>
                        <th>Nazwa</th><th>Opis</th><th>Cena (zl)</th><th>Autor</th><th>Status</th><th>Data dodania</th>
                        <?php if ($zalogowany): ?><th>Akcja</th><?php endif; ?>
                    </tr>
                </thead>
                <tbody>
                <?php while ($p = $wynik->fetch_assoc()): ?>
                    <tr>
                        <td><?= $p['nazwa'] ?></td>
                        <td><?= $p['opis'] ?></td>
                        <td><?= number_format($p['cena'], 2, ',', '') ?></td>
                        <td><?= $p['autor'] ?></td>
                        <td class="<?= $p['status'] ?>"><?= $p['status'] ?></td>
                        <td><?= $p['data_dodania'] ?></td>
                        <?php if ($zalogowany): ?>
                            <td>
                                <?php if ($p['status'] === 'dostepny' && $p['user_id'] != $_SESSION['user_id']): ?>
                                    <form method="post" style="display:inline" onsubmit="return confirm('Czy na pewno chcesz kupic ten produkt?')">
                                        <input type="hidden" name="akcja" value="kup">
                                        <input type="hidden" name="produkt_id" value="<?= $p['id'] ?>">
                                        <button type="submit" class="btn-kup">Kup</button>
                                    </form>
                                <?php elseif ($p['user_id'] == $_SESSION['user_id']): ?>
                                    <span class="info">Twoj produkt</span>
                                <?php elseif ($p['status'] === 'sprzedany'): ?>
                                    <span class="info">Sprzedany</span>
                                <?php endif; ?>
                            </td>
                        <?php endif; ?>
                    </tr>
                <?php endwhile; ?>
                </tbody>
            </table>
        <?php endif; ?>
    <?php endif; ?>
</div>
<script src="script.js"></script>
</body>
</html>
