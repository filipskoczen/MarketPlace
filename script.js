function walidujProdukt() {
    var nazwa = document.getElementById('prodNazwa').value.trim();
    var opis = document.getElementById('prodOpis').value.trim();
    var cena = document.getElementById('prodCena').value;

    if (nazwa === '') { alert('Podaj nazwe produktu.'); return false; }
    if (opis === '') { alert('Podaj opis produktu.'); return false; }
    if (cena === '' || parseFloat(cena) <= 0) { alert('Cena musi byc liczba wieksza od zera.'); return false; }
    return true;
}

function walidujLogowanie() {
    var login = document.forms[0].login.value.trim();
    var haslo = document.forms[0].haslo.value;

    if (login === '') { alert('Podaj login.'); return false; }
    if (haslo === '') { alert('Podaj haslo.'); return false; }
    return true;
}

function walidujRejestracje() {
    var login = document.getElementById('regLogin').value.trim();
    var email = document.getElementById('regEmail').value.trim();
    var haslo = document.getElementById('regHaslo').value;

    if (login.length < 3) { alert('Login musi miec co najmniej 3 znaki.'); return false; }
    if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email)) { alert('Podaj poprawny adres email.'); return false; }
    if (haslo.length < 6) { alert('Haslo musi miec co najmniej 6 znakow.'); return false; }
    return true;
}
