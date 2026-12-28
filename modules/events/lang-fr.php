<?php
/**
 * Scritte per i visitatori: italiano => francese. Davanti a ":" lo spazio è unificatore.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

return array(
	// Date e stato.
	'Programmato'                      => 'Programmé',
	'Rinviato'                         => 'Reporté',
	'Annullato'                        => 'Annulé',
	'Spostato online'                  => 'Déplacé en ligne',
	'Scaduto'                          => 'Terminé',
	'Esaurito'                         => 'Complet',
	'Tutto il giorno'                  => 'Toute la journée',
	'Evento online'                    => 'Événement en ligne',

	// Elenchi e calendario.
	'Eventi'                           => 'Événements',
	'Evento'                           => 'Événement',
	'Categorie degli eventi'           => 'Catégories d\'événements',
	'Categoria evento'                 => 'Catégorie',
	'Tag degli eventi'                 => 'Étiquettes d\'événements',
	'Tag evento'                       => 'Étiquette',
	'Dettaglio'                        => 'En savoir plus',
	'Non ci sono eventi in programma.' => 'Aucun événement à venir.',
	'Non ci sono eventi passati.'      => 'Aucun événement passé.',
	'Nessun evento in questo mese.'    => 'Aucun événement ce mois-ci.',
	'%d evento'                        => '%d événement',
	'%d eventi'                        => '%d événements',
	'Evento precedente'                => 'Événement précédent',
	'Evento successivo'                => 'Événement suivant',
	'Cerca un evento'                  => 'Rechercher un événement',
	'Cerca'                            => 'Rechercher',
	'Periodo'                          => 'Période',
	'In programma'                     => 'À venir',
	'Passati'                          => 'Passés',
	'Categorie'                        => 'Catégories',
	'Tutti'                            => 'Tous',
	'Mese precedente'                  => 'Mois précédent',
	'Mese successivo'                  => 'Mois suivant',
	'Pagine'                           => 'Pages',
	'Carica altri'                     => 'Voir plus',
	'Qualcosa non ha funzionato. Controlla la connessione e riprova.' => 'Une erreur est survenue. Vérifiez votre connexion et réessayez.',

	// Pagina dell'evento.
	'Quando'                           => 'Quand',
	'Dove'                             => 'Où',
	'Prezzo'                           => 'Tarif',
	'Online'                           => 'En ligne',
	'Partecipa online'                 => 'Participer en ligne',
	'Tutte le date'                    => 'Toutes les dates',
	'Aggiungi al calendario'           => 'Ajouter au calendrier',
	'Condividi'                        => 'Partager',
	'Link copiato'                     => 'Lien copié',
	'Mappa'                            => 'Plan',
	'Mostra la mappa'                  => 'Afficher le plan',
	'La mappa arriva da OpenStreetMap, che riceve il tuo indirizzo IP.' => 'Le plan est fourni par OpenStreetMap, qui reçoit votre adresse IP.',
	'Questo evento non c\'è più.'      => 'Cet événement n\'existe plus.',

	// Modulo di prenotazione.
	'Prenota'                          => 'Réserver',
	'Data'                             => 'Date',
	'Nome e cognome'                   => 'Nom et prénom',
	'Email'                            => 'E-mail',
	'Telefono (facoltativo)'           => 'Téléphone (facultatif)',
	'Posti'                            => 'Places',
	'Note (facoltative)'               => 'Remarques (facultatif)',
	'Ho letto l\'<a href="%s" target="_blank">informativa sulla privacy</a>.' => 'J\'ai lu la <a href="%s" target="_blank">politique de confidentialité</a>.',
	'Accetto che i miei dati siano usati per gestire la prenotazione.' => 'J\'accepte que mes données soient utilisées pour gérer la réservation.',
	'Per prenotare attiva JavaScript nel browser.' => 'Pour réserver, activez JavaScript dans votre navigateur.',
	'I posti sono esauriti.'           => 'Il n\'y a plus de places disponibles.',
	'Le prenotazioni sono chiuse.'     => 'Les réservations sont closes.',
	'Le prenotazioni per questa data sono chiuse.' => 'Les réservations pour cette date sont closes.',
	'Prenotazione non riuscita.'       => 'La réservation n\'a pas abouti.',
	'Prenotazione non riuscita. Riprova.' => 'La réservation n\'a pas abouti. Réessayez.',
	'Troppi tentativi. Riprova tra un\'ora.' => 'Trop de tentatives. Réessayez dans une heure.',
	'Scrivi il tuo nome.'              => 'Indiquez votre nom.',
	'Controlla l\'indirizzo email.'    => 'Vérifiez votre adresse e-mail.',
	'Per prenotare serve il consenso sulla privacy.' => 'Pour réserver, vous devez accepter l\'utilisation de vos données.',
	'Puoi prenotare al massimo %d posti.' => 'Nombre maximum de places par réservation : %d.',
	'Questa data non è più disponibile.' => 'Cette date n\'est plus disponible.',
	'Il controllo antispam non è riuscito. Riprova.' => 'La vérification antispam a échoué. Réessayez.',
	'È rimasto %d posto.'              => 'Il reste %d place.',
	'Sono rimasti %d posti.'           => 'Il reste %d places.',
	'Con questa email c\'è già una prenotazione per questa data. Per cambiarla, annullala dal link nell\'email di conferma e rifalla.' => 'Il existe déjà une réservation avec cette adresse e-mail pour cette date. Pour la modifier, annulez-la avec le lien reçu dans l\'e-mail de confirmation, puis réservez à nouveau.',
	'Prenotazione confermata. Abbiamo scritto a %s.' => 'Réservation confirmée. Un e-mail a été envoyé à %s.',
	'Prenotazione confermata. Non siamo riusciti a inviare l\'email: segnati data e orario.' => 'Réservation confirmée. L\'e-mail n\'a pas pu être envoyé : notez la date et l\'heure.',

	// Pagina per annullare.
	'La tua prenotazione'              => 'Votre réservation',
	'Questa prenotazione non c\'è più.' => 'Cette réservation n\'existe plus.',
	'La prenotazione è annullata.'     => 'La réservation est annulée.',
	'L\'evento è già finito.'          => 'L\'événement est déjà terminé.',
	'%d posto prenotato.'              => '%d place réservée.',
	'%d posti prenotati.'              => '%d places réservées.',
	'Annulla la prenotazione'          => 'Annuler la réservation',
	'Vai al sito'                      => 'Aller sur le site',

	// Email.
	'Posti:'                           => 'Places :',
	'Posti rimasti:'                   => 'Places restantes :',
	'Nuova prenotazione:'              => 'Nouvelle réservation :',
	'Prenotazione annullata:'          => 'Réservation annulée :',
	'Prenotazione confermata: {evento}' => 'Réservation confirmée : {evento}',
	'Ti aspettiamo: {evento}'          => 'À bientôt : {evento}',
	"Ciao {nome},\nla tua prenotazione è confermata.\n\n{evento}\n{data}\n{luogo}\nPosti: {posti}\n{link_online}\n\nAggiungi al calendario: {calendario}\nSe non puoi venire, annulla qui: {annulla}" => "Bonjour {nome},\nvotre réservation est confirmée.\n\n{evento}\n{data}\n{luogo}\nPlaces : {posti}\n{link_online}\n\nAjouter au calendrier : {calendario}\nSi vous ne pouvez pas venir, annulez ici : {annulla}",
	"Ciao {nome},\nti ricordiamo l'evento che hai prenotato.\n\n{evento}\n{data}\n{luogo}\nPosti: {posti}\n{link_online}\n\nSe non puoi venire, annulla qui: {annulla}" => "Bonjour {nome},\nnous vous rappelons l'événement que vous avez réservé.\n\n{evento}\n{data}\n{luogo}\nPlaces : {posti}\n{link_online}\n\nSi vous ne pouvez pas venir, annulez ici : {annulla}",
);
