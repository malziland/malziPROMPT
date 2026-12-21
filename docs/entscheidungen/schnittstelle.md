# Schutz der Schnittstelle: eigene Herkunft, Siegel, Grenzen, Kosten reservieren

## Kontext

Die Schnittstelle [`web/api.php`](../../web/api.php) ist öffentlich erreichbar und gibt jede Anfrage mit dem Schlüssel des Betreibers an eine bezahlte KI weiter. Ohne Schutz könnte jede fremde Seite oder jedes Skript sie als kostenlose KI benutzen, Antworten der KI fälschen oder den Tagesdeckel in Minuten aufbrauchen. Der Server hält aber kein Gespräch und kennt keine Konten (Entscheidung [Datenschutz](datenschutz.md)); der Schutz muss ohne beides auskommen.

## Entscheidung

- **Nur die eigene Seite.** Die Schnittstelle nimmt nur `POST` mit `Content-Type: application/json` an und lehnt jeden `Origin` ab, der nicht genau Schema, Host und Port der eigenen Seite trägt. Fremde Seiten lösen so keine Anfrage aus.
- **Siegel über den Verlauf.** Jede Antwort der KI trägt ein Siegel (HMAC-SHA256 mit einem Geheimnis des Servers) über die gewählte Klasse und den ganzen Verlauf bis zu dieser Antwort. Die nächste Anfrage muss den Verlauf mit gültigem Siegel mitbringen. So kann niemand Antworten der KI erfinden, umschreiben oder aus einem anderen Gespräch einsetzen. Wer das Format der Nachrichten ändert, ändert die Kennung im Siegel mit.
- **Grenzen je Absender und Tag.** Der Server zählt Aufrufe und Kosten je Tag gesamt, je Workshop-Code und je Absender. Der Absender ist ein Kurzwert aus Adresse und Datum (HMAC), bei IPv6 über den Anschluss (/64). Grenzen: Tagesdeckel für Antworten, Tageslimit in Euro, Limit je Absender in Euro, Aufrufe je Absender und Tag und je Minute. Alle Werte stehen nur in [`web/intern/einstellungen.vorlage.php`](../../web/intern/einstellungen.vorlage.php).
- **Kosten vorher reservieren.** Vor jeder KI-Anfrage reserviert der Server die höchstmöglichen Kosten dieser Anfrage gegen alle Grenzen. Danach verbucht er die echten Kosten. Zurückgebucht wird nur, wenn der Anbieter klar abgelehnt hat. Reicht die Reserve nicht, kommt keine Anfrage zustande.
- **Frist je Aufruf.** Jeder Aufruf hat eine feste Frist (`ki_frist_s`, für den Schluss `ki_frist_schluss_s`); zweite Versuche und Nachfragen laufen nur in der übrigen Zeit.
- **Größe und Form der Anfrage** sind begrenzt und werden geprüft, bevor die KI etwas sieht.
- **Skripte nur mit Hash.** Die Seiten bekommen ihre Content-Security-Policy beim Bauen, mit dem Hash jedes Skripts. Kein Skript von außen, kein `fetch` an fremde Adressen.

## Folgen

- Missbrauch kostet höchstens, was die Grenzen erlauben; ein Notschalter steht im [RUNBOOK](../RUNBOOK.md#8-notschalter).
- Viele Geräte hinter einer Adresse (Schulnetz) teilen sich das Limit je Absender. Für Workshops gibt es Codes mit eigenem Limit.
- Das Siegel-Geheimnis entsteht beim ersten Aufruf am Server und kommt nie ins Paket. Wer es löscht, macht laufende Gespräche ungültig.
- Die Origin-Prüfung schützt vor fremden Seiten im Browser. Ein Werkzeug außerhalb des Browsers (etwa `curl`) schickt keinen `Origin` oder setzt ihn selbst; dagegen wirken nur Siegel, Grenzen und Kosten-Reserve.

## Verworfene Wege

- **Siegel je Antwort ohne Verlauf:** ließ sich wiederverwenden.
- **IP-Adresse im Klartext oder als einfacher Hash:** Klartext widerspricht der Zusage; ein einfacher Hash lässt sich über den kleinen Adressraum zurückrechnen.
- **`X-Forwarded-For` statt der Adresse der Verbindung:** vom Aufrufer frei setzbar.
- **Kosten erst nachher zählen:** gleichzeitige Anfragen könnten den Deckel überschreiten, bevor eine verbucht ist.

## Wo im Code geprüft

- Herkunft und Form: `origin_eigen()`, `absender_pruefen()`, `koerper_lesen()`, `nachrichten_pruefen()` in [`lib/server/anfrage.php`](../../lib/server/anfrage.php).
- Siegel und Absender: `siegel()`, `siegel_pruefen()`, `herkunft()`, `anschluss()`, `geheimnis()` in [`lib/server/siegel.php`](../../lib/server/siegel.php).
- Grenzen: `aufruf_grenze()`, `aufruf_zaehlen()` in [`lib/server/zaehler.php`](../../lib/server/zaehler.php); Codes: `code_pruefen()` in [`lib/server/zugang.php`](../../lib/server/zugang.php).
- Kosten: `konto_reservieren()`, `konto_verbuchen()`, `konto_abrechnen()` in [`lib/server/kosten.php`](../../lib/server/kosten.php); Obergrenze `ki_obergrenze()` in [`lib/server/ki_aufruf.php`](../../lib/server/ki_aufruf.php).
- Frist: [`lib/server/vorgaben.php`](../../lib/server/vorgaben.php).
- Tests: [`tests/server/02_tagesdeckel.php`](../../tests/server/02_tagesdeckel.php), [`03_zugang.php`](../../tests/server/03_zugang.php), [`29_frist_und_kosten.php`](../../tests/server/29_frist_und_kosten.php), [`47_adresse_der_seite.php`](../../tests/server/47_adresse_der_seite.php), [`48_last_und_absender.php`](../../tests/server/48_last_und_absender.php), [`51_schutzschalter.php`](../../tests/server/51_schutzschalter.php).
