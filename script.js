function walidujProdukt() {
    var nazwa = document.getElementById('prodNazwa').value.trim();
    var opis = document.getElementById('prodOpis').value.trim();
    var cena = document.getElementById('prodCena').value;

    if (nazwa === '') { alert('Podaj nazwe produktu.'); return false; }
    if (opis === '') { alert('Podaj opis produktu.'); return false; }
    if (cena === '' || parseFloat(cena) <= 0) { alert('Cena musi byc liczba wieksza od zera.'); return false; }
    return true;
}
