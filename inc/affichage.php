<?php
// Les façons d'afficher une donnée comparées dans les modules XSS.

/* ---------- Module 4 : XSS réfléchi ---------- */

function resultat_vulnerable(string $q): string
{
    // DANGER : la saisie devient du HTML
    return "<input name=\"q\" value=\"$q\" data-attribut>
            <div>Résultats pour : <span data-zone>$q</span></div>";
}

function resultat_protege(string $q): string
{
    // SÛR : < > & et les guillemets deviennent du simple texte
    $sur = htmlspecialchars($q, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    return "<input name=\"q\" value=\"$sur\" data-attribut>
            <div>Résultats pour : <span data-zone>$sur</span></div>";
}

function entete_csp(): void
{
    // Filet de sécurité : seuls les fichiers .js du site sont exécutés
    header("Content-Security-Policy: default-src 'self'; "
         . "script-src 'self'; object-src 'none'; base-uri 'none'");
}

/* ---------- Module 5 : XSS stocké ---------- */

function commentaire_brut(array $c): string
{
    // DANGER : tout ce qui sort de la base est affiché tel quel
    return "<article data-zone>
              <a href=\"{$c['site']}\">{$c['auteur']}</a>
              <p>{$c['message']}</p>
            </article>";
}

function commentaire_echappe(array $c): string
{
    $s = fn (string $v) => htmlspecialchars($v, ENT_QUOTES, 'UTF-8');
    // DANGER : « javascript:… » ne contient aucun caractère à échapper
    return "<article>
              <a href=\"{$s($c['site'])}\">{$s($c['auteur'])}</a>
              <p data-zone>{$s($c['message'])}</p>
            </article>";
}

function commentaire_protege(array $c): string
{
    $s = fn (string $v) => htmlspecialchars($v, ENT_QUOTES, 'UTF-8');
    $nom = $s($c['auteur']);
    // SÛR : on n'accepte que les liens http et https
    $schema = strtolower((string) parse_url($c['site'], PHP_URL_SCHEME));
    if (in_array($schema, ['http', 'https'], true)) {
        $nom = "<a href=\"{$s($c['site'])}\">$nom</a>";
    }
    return "<article>
              $nom
              <p data-zone>{$s($c['message'])}</p>
            </article>";
}
