<?php

declare(strict_types=1);

namespace Mush\MetaGame\Normalizer;

use Doctrine\Common\Collections\ArrayCollection;
use Mush\Chat\Entity\Message;
use Mush\Game\Enum\CharacterEnum;
use Mush\Game\Service\TranslationServiceInterface;
use Symfony\Component\Serializer\Normalizer\NormalizerInterface;

final readonly class ModerationMessageNormalizer implements NormalizerInterface
{
    public function __construct(private TranslationServiceInterface $translationService) {}

    public function supportsNormalization($data, ?string $format = null, array $context = []): bool
    {
        return $data instanceof Message && \in_array('moderation_read', $context['groups'] ?? [], true);
    }

    public function getSupportedTypes(?string $format): array
    {
        return [
            Message::class => false,
        ];
    }

    public function normalize($object, ?string $format = null, array $context = []): array
    {
        /** @var Message $message */
        $message = $object;
        $language = $message->getChannel()->getDaedalusInfo()->getLanguage();

        // get 2 or all children messages
        $children = $message->getChild();
        $childrenCount = $children->count();

        if (\in_array('all_children', $context, true) || $childrenCount < 3) {
            $childMessages = $children->map(fn (Message $child) => $this->normalize($child, $format, $context))->toArray();
        } else {
            $m = $children->slice($children->count() - 2);
            $childMessages = new ArrayCollection(array_values($m))->map(fn (Message $child) => $this->normalize($child, $format, $context))->toArray(); // need array_value to reset the keys
        }

        // get author seen by player
        $character = null;
        if ($message->getNeron()) {
            $character = CharacterEnum::NERON;
        } elseif ($message->getAuthor()) {
            $character = $message->getAuthor()?->getCharacterConfig()->getName();
        }

        $translationParameters = $message->getTranslationParameters();

        $translatedAuthor = $this->getAuthor($message, $language);
        $translatedPirateAuthor = $this->getPirateAuthor($message, $language);
        $translatedMessage = $this->getMessage($message, $language, $translationParameters);

        return [
            'id' => $message->getId(),
            'character' => [
                'key' => $character,
                'value' => $this->translationService->translate(
                    "{$character}.name",
                    [],
                    'characters',
                    $language
                ) . $this->getDisplayedAuthor($message, $translatedAuthor, $translatedPirateAuthor),
            ],
            'message' => $translatedMessage !== $message->getMessage() ? $translatedMessage . " ({$message->getMessage()})" : $translatedMessage,
            'date' => $message->getCreatedAt()?->format('d/m/Y H:i'),
            'child' => $childMessages,
            'numberOfChildren' => $childrenCount,
        ];
    }

    private function getMessage(Message $message, string $language, array $translationParameters): string
    {
        $translatedMessage = $message->getMessage();
        if ($message->isNeronMessage()) {
            $translatedMessage = $this->translationService->translate(
                $message->getMessage(),
                $translationParameters,
                'neron',
                $language
            );
        } else {
            $translatedMessage = $this->translationService->translate(
                $message->getMessage(),
                $translationParameters,
                'event_log',
                $language
            );
        }

        return $translatedMessage;
    }

    private function getAuthor(Message $message, string $language): ?string
    {
        if ($message->getAuthor()) {
            return $this->translationService->translate(
                $message->getAuthor()?->getCharacterConfig()->getName(),
                [],
                'characters',
                $language
            );
        }

        return null;
    }

    private function getPirateAuthor(Message $message, string $language): ?string
    {
        if ($message->getPirateAuthor()) {
            return $this->translationService->translate(
                $message->getPirateAuthor()?->getCharacterConfig()->getName(),
                [],
                'characters',
                $language
            );
        }

        return null;
    }

    private function getDisplayedAuthor(Message $message, ?string $translatedAuthor, ?string $translatedPirateAuthor): string
    {
        if ($message->isAGhostMessage()) {
            return ' (Ghost)';
        }
        if ($translatedPirateAuthor) {
            return " ({$translatedPirateAuthor})";
        }
        if ($message->getNeron() && $translatedAuthor) {
            return " ({$translatedAuthor})";
        }

        return '';
    }
}
