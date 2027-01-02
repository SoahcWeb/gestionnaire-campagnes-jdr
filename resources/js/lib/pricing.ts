import aiPlans from './aiPlans.json';

const quotaFormatter = new Intl.NumberFormat('fr-BE');
const formatQuota = (credits: number) => quotaFormatter.format(credits);
const priceFormatter = new Intl.NumberFormat('fr-BE', {
    style: 'currency',
    currency: 'EUR',
});
const formatPrice = (cents: number) => priceFormatter.format(cents / 100);

export const pricingTitle = 'Trouvez votre formule idéale';
export const pricingSubtitle =
    'Préparez vos campagnes, créez vos univers et donnez vie à vos aventures avec Chroniques.';

export const plans = [
    {
        id: 'bronze',
        name: 'Bronze',
        price: 'Gratuit',
        description:
            'Pour découvrir Chroniques et lancer ses premières aventures.',
        action: 'Commencer gratuitement',
        credits: formatQuota(aiPlans.quotas.bronze),
        campaigns: '2',
        players: '5',
        storage: '100 Mo',
        themes: 'Thèmes de base',
        unlimitedContent: false,
        pdf: false,
        highQuality: false,
    },
    {
        id: 'argent',
        name: 'Argent',
        price: formatPrice(aiPlans.pricesEurCents.argent),
        description:
            'Pour les maîtres de jeu qui préparent régulièrement leurs sessions.',
        action: 'Choisir Argent',
        credits: formatQuota(aiPlans.quotas.argent),
        campaigns: '10',
        players: '10',
        storage: '2 Go',
        themes: 'Thèmes supplémentaires',
        unlimitedContent: true,
        pdf: true,
        highQuality: false,
    },
    {
        id: 'or',
        name: 'Or',
        price: formatPrice(aiPlans.pricesEurCents.or),
        description:
            'Pour les maîtres de jeu qui souhaitent créer des univers ambitieux.',
        action: 'Choisir Or',
        credits: formatQuota(aiPlans.quotas.or),
        campaigns: '∞',
        players: '∞',
        storage: '10 Go',
        themes: 'Tous les thèmes graphiques',
        unlimitedContent: true,
        pdf: true,
        highQuality: true,
    },
] as const;

type Plan = (typeof plans)[number];
type Value = string | boolean;

export function planHighlights(plan: Plan): string[] {
    const shared = [
        `${plan.credits} crédits par mois`,
        plan.campaigns === '∞'
            ? 'Campagnes illimitées'
            : `${plan.campaigns} campagnes`,
        plan.unlimitedContent
            ? 'Quêtes et lieux illimités'
            : 'Gestion des quêtes et des lieux',
    ];
    const capacity = [
        plan.players === '∞'
            ? 'Joueurs illimités'
            : `${plan.players} joueurs par campagne`,
        `${plan.storage} de stockage`,
    ];

    switch (plan.id) {
        case 'bronze':
            return [
                ...shared,
                'Génération IA',
                ...capacity,
                'Campagnes privées',
            ];
        case 'argent':
            return [...shared, ...capacity, 'Export PDF', plan.themes];
        case 'or':
            return [
                ...shared,
                ...capacity,
                plan.themes,
                'Génération d’images haute qualité',
                'Fonctionnalités avancées',
            ];
    }
}

type FeatureRow = {
    label: string;
    status: 'Disponible' | 'Proposé';
    values: Value[];
};

function row(
    label: string,
    status: FeatureRow['status'],
    value: Value | ((plan: Plan) => Value),
): FeatureRow {
    return {
        label,
        status,
        values: plans.map((plan) =>
            typeof value === 'function' ? value(plan) : value,
        ),
    };
}

export const comparison = [
    {
        title: 'Gestion des campagnes',
        rows: [
            row('Nombre de campagnes', 'Proposé', (plan) => plan.campaigns),
            row('Quêtes manuelles', 'Disponible', (plan) =>
                plan.unlimitedContent ? '∞' : true,
            ),
            row('Lieux manuels', 'Disponible', (plan) =>
                plan.unlimitedContent ? '∞' : true,
            ),
            row('Personnages et PNJ', 'Proposé', true),
            row('Joueurs par campagne', 'Proposé', (plan) => plan.players),
            row('Campagnes privées', 'Disponible', true),
            row('Historique des séances et notes', 'Disponible', true),
        ],
    },
    {
        title: 'Intelligence artificielle',
        rows: [
            row('Crédits mensuels', 'Disponible', (plan) => plan.credits),
            row('Génération de campagnes', 'Disponible', true),
            row('Génération de quêtes', 'Disponible', true),
            row('Génération de lieux', 'Disponible', true),
            row(
                'Génération de personnages',
                'Proposé',
                (plan) => plan.id !== 'bronze',
            ),
            row('Génération d’images', 'Disponible', true),
            row('Haute qualité', 'Proposé', (plan) => plan.highQuality),
            row('Génération en lot', 'Proposé', (plan) => plan.id === 'or'),
        ],
    },
    {
        title: 'Personnalisation',
        rows: [
            row('Thèmes graphiques', 'Proposé', (plan) => plan.themes),
            row('Cadres de campagnes', 'Disponible', true),
            row(
                'Personnalisation avancée',
                'Proposé',
                (plan) => plan.id === 'or',
            ),
            row('Stockage des images', 'Proposé', (plan) => plan.storage),
        ],
    },
    {
        title: 'Export et collaboration',
        rows: [
            row('Export des données', 'Proposé', (plan) => plan.id === 'or'),
            row('Export PDF', 'Proposé', (plan) => plan.pdf),
            row('Gestion des joueurs', 'Disponible', true),
        ],
    },
];

export const proposedGenerationCredits = aiPlans.rates;

export const generationCosts = [
    ['Description de lieu', proposedGenerationCredits.place],
    ['Quête', proposedGenerationCredits.quest],
    ['Personnage / PNJ', proposedGenerationCredits.character],
    ['Campagne', proposedGenerationCredits.campaign],
    ['Image standard', proposedGenerationCredits.standardImage],
    ['Image haute qualité', proposedGenerationCredits.highQualityImage],
] as const;

export function proposedImageOffer(
    quality?: string | null,
    resolution?: string | null,
) {
    if (!quality || !resolution) return null;
    return quality === 'low' && resolution === '1K'
        ? {
              label: 'Image standard',
              credits: proposedGenerationCredits.standardImage,
          }
        : {
              label: 'Image haute qualité',
              credits: proposedGenerationCredits.highQualityImage,
          };
}

export const topUps = [
    { id: 'bronze', name: 'Petit coffre', credits: '200', price: '2,99 €' },
    { id: 'argent', name: 'Coffre d’argent', credits: '600', price: '7,99 €' },
    { id: 'or', name: 'Coffre d’or', credits: '1 500', price: '17,99 €' },
] as const;

export const pricingFaq = [
    [
        'Puis-je utiliser Chroniques gratuitement ?',
        'Oui. Les comptes commencent avec le quota IA du palier Bronze. La création manuelle reste gratuite.',
    ],
    [
        'À quoi servent les crédits ?',
        'Les générations IA réservent un montant fixe en crédits applicatifs. Un appel fournisseur échoué libère la réservation.',
    ],
    [
        'Les créations manuelles consomment-elles des crédits ?',
        'Non. La création manuelle ne consomme aucun crédit.',
    ],
    [
        'Quand mes crédits sont-ils renouvelés ?',
        'Le quota se renouvelle le premier jour du mois à minuit UTC. Le solde restant ne se reporte pas.',
    ],
    [
        'Que deviennent mes crédits achetés ?',
        'Les crédits de recharge resteraient disponibles, et les crédits mensuels seraient consommés en premier. Les recharges sont indisponibles actuellement.',
    ],
    [
        'Puis-je changer d’abonnement ?',
        'Un administrateur peut changer le palier d’un compte. Aucun abonnement payant ne peut être souscrit actuellement.',
    ],
    [
        'Puis-je annuler mon abonnement ?',
        'Il n’existe aucun abonnement payant actif à annuler. Les modalités d’annulation restent à définir.',
    ],
    [
        'Mes campagnes restent-elles accessibles après annulation ?',
        'Aujourd’hui, l’accès dépend de votre rôle et de votre appartenance à la campagne. Les règles applicables après une annulation restent à définir.',
    ],
    [
        'Mes joueurs doivent-ils payer ?',
        'Aujourd’hui, les joueurs invités peuvent rejoindre une campagne avec un compte Chroniques gratuit. Les conditions des futures offres restent à confirmer.',
    ],
] as const;
