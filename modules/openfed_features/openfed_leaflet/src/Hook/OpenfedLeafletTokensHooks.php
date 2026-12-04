<?php

namespace Drupal\openfed_leaflet\Hook;

use Drupal\Core\DependencyInjection\ClassResolverInterface;
use Drupal\Core\Render\BubbleableMetadata;
use Drupal\openfed_leaflet\TokenOperations;
use Drupal\Core\Hook\Attribute\Hook;

/**
 * Hook implementations for openfed_leaflet.
 */
class OpenfedLeafletTokensHooks {

  /**
   * Constructs a new OpenfedLeafletTokensHooks object.
   *
   * @param \Drupal\Core\DependencyInjection\ClassResolverInterface $classResolver
   *   The class resolver service.
   */
  public function __construct(
    private readonly ClassResolverInterface $classResolver,
  ) {}

  /**
   * Implements hook_token_info().
   */
  #[Hook('token_info')]
  public function tokenInfo(): array {
    /** @var \Drupal\openfed_leaflet\TokenOperations $tokenOperations */
    $tokenOperations = $this->classResolver->getInstanceFromDefinition(TokenOperations::class);
    return $tokenOperations->tokenInfo();
  }

  /**
   * Implements hook_tokens().
   */
  #[Hook('tokens')]
  public function tokens(string $type, array $tokens, array $data, array $options, BubbleableMetadata $bubbleable_metadata): array {
    /** @var \Drupal\openfed_leaflet\TokenOperations $tokenOperations */
    $tokenOperations = $this->classResolver->getInstanceFromDefinition(TokenOperations::class);
    return $tokenOperations->tokens($type, $tokens, $data, $options, $bubbleable_metadata);
  }

}
