/**
 * Validation côté client des formulaires du module Déchets & Traitements.
 * Activée par l'attribut data-validate="dechet" | "categorie" | "traitement" sur le <form>.
 * Les mêmes règles sont revérifiées côté serveur (PHP) : models/Dechet.php, models/Categorie.php, models/Traitement.php.
 */
(function () {
    "use strict";

    var RULES = {
        dechet: {
            nom_dechet:    { label: "Le nom du déchet", required: true, max: 150 },
            categorie:     { label: "La catégorie", required: true },
            poids:         { label: "Le poids", required: true, number: true, gt: 0, lte: 1000, unit: "kg" },
            quantite:      { label: "La quantité", required: true, integer: true, gte: 1, lte: 10000 },
            lieu_collecte: { label: "Le lieu de collecte", required: true, max: 200 },
            notes:         { label: "Les remarques", max: 1000 }
        },
        categorie: {
            libelle:     { label: "Le nom du type de déchet", required: true, max: 80 },
            slug:        { label: "L'identifiant", required: true, pattern: /^[a-z0-9_]{2,30}$/,
                           patternMsg: "L'identifiant doit contenir 2 à 30 caractères : minuscules, chiffres ou « _ »." },
            facteur_co2: { label: "Le facteur CO₂", required: true, number: true, gte: 0, lte: 50 },
            methode:     { label: "L'intitulé de la méthode", required: true, max: 150 }
        },
        traitement: {
            code_lot:           { label: "Le code du lot", required: true, pattern: /^[A-Za-z0-9-]{3,30}$/,
                                  patternMsg: "Le code du lot doit contenir 3 à 30 caractères alphanumériques ou tiret (ex: TR-206)." },
            dechet_id:          { label: "Le déchet associé", required: true },
            methode_traitement: { label: "La méthode de traitement", required: true, max: 150 },
            centre_traitement:  { label: "Le centre de traitement", required: true, max: 150 },
            date_traitement:    { label: "La date de traitement", required: true },
            taux_valorisation:  { label: "Le taux de valorisation", required: true, number: true, gte: 0, lte: 100, unit: "%" },
            statut:             { label: "Le statut", required: true },
            observations:       { label: "Les observations", max: 1000 }
        }
    };

    function check(rule, raw) {
        var v = String(raw == null ? "" : raw).trim();
        if (rule.required && v === "") return rule.label + " est obligatoire.";
        if (v === "") return "";
        if (rule.max && v.length > rule.max) return rule.label + " ne doit pas dépasser " + rule.max + " caractères.";
        if (rule.pattern && !rule.pattern.test(v)) return rule.patternMsg || rule.label + " est invalide.";
        if (rule.number || rule.integer) {
            var n = Number(v.replace(",", "."));
            if (isNaN(n)) return rule.label + " doit être un nombre.";
            if (rule.integer && (!/^\d+$/.test(v))) return rule.label + " doit être un entier.";
            if (rule.gt !== undefined && !(n > rule.gt)) return rule.label + " doit être supérieur à " + rule.gt + (rule.unit ? " " + rule.unit : "") + ".";
            if (rule.gte !== undefined && n < rule.gte) return rule.label + " doit être supérieur ou égal à " + rule.gte + (rule.unit ? " " + rule.unit : "") + ".";
            if (rule.lte !== undefined && n > rule.lte) return rule.label + " ne peut pas dépasser " + rule.lte + (rule.unit ? " " + rule.unit : "") + ".";
        }
        return "";
    }

    function showError(field, msg) {
        var holder = field.parentNode.querySelector(".js-erreur");
        if (!msg) {
            if (holder) holder.remove();
            field.classList.remove("border-rose-400");
            return;
        }
        if (!holder) {
            holder = document.createElement("p");
            holder.className = "js-erreur text-xs text-rose-600 mt-1";
            holder.setAttribute("role", "alert");
            field.parentNode.appendChild(holder);
        }
        holder.textContent = msg;
        field.classList.add("border-rose-400");
    }

    function validateField(form, rules, name) {
        var field = form.elements[name];
        if (!field) return true;
        var msg = check(rules[name], field.value);

        // Règle métier croisée sur traitement : statut "certifie" => taux >= 50 %
        if (!msg && form.getAttribute("data-validate") === "traitement" && (name === "taux_valorisation" || name === "statut")) {
            var statutEl = form.elements["statut"];
            var tauxEl = form.elements["taux_valorisation"];
            if (statutEl && tauxEl && (statutEl.value === "certifie" || statutEl.value === "en_cours")) {
                var taux = Number(String(tauxEl.value).replace(",", "."));
                if (!isNaN(taux) && taux < 50) {
                    if (name === "taux_valorisation") {
                        msg = "Un traitement accepté (en cours) ou certifié exige un taux de valorisation d'au moins 50 %.";
                    }
                }
            }
        }

        showError(field, msg);
        return msg === "";
    }

    document.querySelectorAll("form[data-validate]").forEach(function (form) {
        var rules = RULES[form.getAttribute("data-validate")];
        if (!rules) return;

        Object.keys(rules).forEach(function (name) {
            var field = form.elements[name];
            if (!field) return;
            field.addEventListener("blur", function () { validateField(form, rules, name); });
            field.addEventListener("input", function () {
                if (field.parentNode.querySelector(".js-erreur")) validateField(form, rules, name);
            });
            field.addEventListener("change", function () {
                validateField(form, rules, name);
                if (form.getAttribute("data-validate") === "traitement" && name === "statut" && form.elements["taux_valorisation"]) {
                    validateField(form, rules, "taux_valorisation");
                }
            });
        });

        // Phase de capture : bloque l'envoi avant les autres écouteurs de la page si une règle échoue
        form.addEventListener("submit", function (e) {
            var firstInvalid = null;
            Object.keys(rules).forEach(function (name) {
                if (!validateField(form, rules, name) && !firstInvalid) firstInvalid = form.elements[name];
            });
            if (firstInvalid) {
                e.preventDefault();
                e.stopImmediatePropagation();
                firstInvalid.focus();
            }
        }, true);
    });
})();
