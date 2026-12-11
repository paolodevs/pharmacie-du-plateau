<?php

namespace Database\Seeders;

use App\Models\Publication;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class PublicationSeeder extends Seeder
{
    public function run(): void
    {
        $publications = [
            [
                'titre' => 'Bien s’informer avant une consultation',
                'resume' => 'Préparez vos questions et trouvez les bons interlocuteurs pour parler de votre santé.',
                'contenu' => implode("\n\n", [
                    'Avant un échange avec un professionnel de santé, notez les questions que vous souhaitez poser et les points que vous voulez éclaircir. Décrivez vos préoccupations avec vos propres mots et signalez les informations que le professionnel vous demande de partager.',
                    'Privilégiez les sources officielles et les conseils d’un professionnel qualifié. Les informations générales trouvées en ligne ne tiennent pas nécessairement compte de votre situation personnelle.',
                ]),
            ],
            [
                'titre' => 'Reconnaître et signaler un effet indésirable',
                'resume' => 'Les signes à surveiller et les démarches à suivre après l’utilisation d’un produit de santé.',
                'contenu' => implode("\n\n", [
                    'Un signe inhabituel peut apparaître après l’utilisation d’un médicament ou d’un autre produit de santé. Il n’est pas toujours causé par le produit, mais il est utile de le signaler à un professionnel afin qu’il puisse vous orienter.',
                    'Notez le nom du produit, la dose, le moment de son utilisation et les symptômes observés. En cas de réaction grave ou soudaine — difficulté à respirer, gonflement du visage ou de la gorge, malaise important — demandez immédiatement une aide médicale d’urgence. Pour tout autre effet, sollicitez rapidement l’avis d’un professionnel et ne modifiez pas un traitement prescrit sans avis médical.',
                    'Que faire ?',
                    'En cas de réaction grave ou soudaine, comme une difficulté à respirer, un gonflement du visage ou de la gorge, ou un malaise important, demandez immédiatement une aide médicale d’urgence.',
                    'Pour tout autre effet inhabituel, contactez un professionnel de santé ou demandez conseil à votre pharmacien. N’interrompez pas un traitement prescrit sans avis médical, sauf consigne d’urgence.',
                    'Gardez l’emballage et notez le nom du produit, la dose utilisée, la date de début, les symptômes ressentis et le moment où ils sont apparus.',
                    'Vous pouvez également signaler l’effet indésirable au dispositif officiel de pharmacovigilance de votre pays. La pharmacie peut vous renseigner sur la démarche à suivre et les coordonnées du service compétent.',
                    'Le signalement contribue à mieux surveiller la sécurité des médicaments et des autres produits de santé. Il ne remplace pas une consultation ni une prise en charge médicale.',
                ]),
            ],
            [
                'titre' => 'Rapporter les médicaments périmés ou inutilisés',
                'resume' => 'Les bons gestes pour éviter les risques liés aux médicaments conservés à la maison.',
                'contenu' => implode("\n\n", [
                    'Ne prenez pas un médicament périmé, détérioré ou dont l’emballage a changé. Ne le donnez pas à une autre personne et ne le jetez pas dans les toilettes ou l’évier.',
                    'Demandez à votre pharmacie quelles modalités de collecte sont disponibles dans votre région. Gardez si possible les produits dans leur emballage d’origine et hors de portée des enfants, en attendant de les rapporter.',
                ]),
            ],
            [
                'titre' => 'Adopter les bons réflexes avec ses médicaments',
                'resume' => 'Quelques habitudes simples pour conserver et utiliser ses médicaments avec prudence.',
                'contenu' => implode("\n\n", [
                    'Lisez les instructions qui accompagnent votre traitement et respectez les indications données par le professionnel de santé. En cas de doute sur la dose, l’horaire ou la façon de prendre un médicament, demandez conseil avant de modifier vos habitudes.',
                    'Conservez les médicaments dans leur emballage, selon les conditions indiquées, et hors de portée des enfants. N’utilisez pas le traitement d’une autre personne et vérifiez régulièrement les dates de péremption.',
                ]),
            ],
        ];

        foreach ($publications as $donnees) {
            $slug = Str::slug($donnees['titre']);
            $publication = Publication::query()->where('slug', $slug)->first();

            if ($publication !== null) {
                continue;
            }

            $publication = Publication::create($donnees);
            $publication->publier();
        }
    }
}
