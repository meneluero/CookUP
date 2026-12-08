<?php

declare(strict_types=1);

namespace App\Controller;

use App\Entity\User;
use App\Repository\UserRepository;

final class PricingController extends AppController
{
    public function __construct(private readonly UserRepository $userRepository)
    {
    }

    public function index(): void
    {
        $userId = $this->currentUserId();
        $currentRole = $userId === null ? null : $this->userRepository->find($userId)?->getRole();
        $limit = ['limit' => User::STARTER_LOOP_LIMIT];

        $this->render('pricing', [
            'pageTitle' => $this->t('nav.pricing') . ' | CookUP+',
            'activeNav' => 'pricing',
            'notice' => isset($_GET['upgraded']) ? $this->t('pricing.notice.upgraded') : null,
            'plans' => [
                [
                    'name' => 'Starter',
                    'price' => $this->t('pricing.price_free'),
                    'note' => $this->t('pricing.starter.note'),
                    'features' => [
                        $this->t('pricing.feature.upload_limit', $limit),
                        $this->t('pricing.feature.download_mp3'),
                        $this->t('pricing.feature.collabs'),
                        $this->t('pricing.feature.favorites'),
                    ],
                    'highlighted' => false,
                    'cta' => $this->planAction(User::ROLE_STARTER, $currentRole),
                ],
                [
                    'name' => 'Pro',
                    'price' => $this->t('pricing.price_free'),
                    'note' => $this->t('pricing.pro.note'),
                    'features' => [
                        $this->t('pricing.feature.upload_unlimited'),
                        $this->t('pricing.feature.download_wav'),
                        $this->t('pricing.feature.collabs'),
                        $this->t('pricing.feature.favorites'),
                    ],
                    'highlighted' => true,
                    'cta' => $this->planAction(User::ROLE_PRO, $currentRole),
                ],
            ],
            'comparison' => [
                [
                    'feature' => $this->t('pricing.compare.uploads'),
                    'starter' => $this->t('pricing.compare.up_to', $limit),
                    'pro' => $this->t('pricing.compare.unlimited'),
                ],
                ['feature' => $this->t('pricing.compare.format'), 'starter' => 'MP3', 'pro' => $this->t('pricing.compare.wav_or_mp3')],
                ['feature' => $this->t('pricing.compare.collabs'), 'starter' => $this->t('pricing.compare.yes'), 'pro' => $this->t('pricing.compare.yes')],
            ],
        ]);
    }

    public function upgrade(): void
    {
        // tylko Starter może przejść na Pro - Pro i Admin dostają 403, gość trafia na logowanie
        $user = $this->requireRole($this->userRepository, User::ROLE_STARTER);
        $this->requireCsrfToken();

        // bez płatności - Upgrade tylko zmienia rolę w bazie
        $this->userRepository->updateRole($user->getId(), User::ROLE_PRO);

        $this->redirect('/pricing?upgraded=1');
    }

    /**
     * Co widać pod planem: link (gość), przycisk Upgrade (Starter przy planie Pro) albo sam napis.
     *
     * @return array{type: 'link'|'upgrade'|'label', label: string, href?: string}
     */
    private function planAction(string $planRole, ?string $currentRole): array
    {
        if ($currentRole === null) {
            return $planRole === User::ROLE_STARTER
                ? ['type' => 'link', 'label' => $this->t('pricing.cta.create_account'), 'href' => '/register']
                : ['type' => 'link', 'label' => $this->t('pricing.cta.sign_in_to_upgrade'), 'href' => '/login'];
        }

        if ($currentRole === $planRole) {
            return ['type' => 'label', 'label' => $this->t('pricing.cta.current')];
        }

        if ($currentRole === User::ROLE_STARTER) {
            return ['type' => 'upgrade', 'label' => $this->t('pricing.cta.upgrade')];
        }

        return ['type' => 'label', 'label' => $this->t($currentRole === User::ROLE_ADMIN ? 'pricing.cta.included_admin' : 'pricing.cta.included_pro')];
    }
}
