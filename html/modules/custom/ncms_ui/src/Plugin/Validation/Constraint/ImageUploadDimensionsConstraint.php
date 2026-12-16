<?php

namespace Drupal\ncms_ui\Plugin\Validation\Constraint;

use Drupal\Core\StringTranslation\TranslatableMarkup;
use Drupal\Core\Validation\Attribute\Constraint;
use Drupal\file\Plugin\Validation\Constraint\FileImageDimensionsConstraint;
use Symfony\Component\Validator\Attribute\HasNamedArguments;

/**
 * Limits image upload dimensions before resizing accepted images.
 */
#[Constraint(
  id: 'ImageUploadDimensions',
  label: new TranslatableMarkup('File Image Dimensions', [], ['context' => 'Validation']),
  type: 'file',
)]
class ImageUploadDimensionsConstraint extends FileImageDimensionsConstraint {

  /**
   * The maximum input dimensions before the image toolkit may process a file.
   */
  public const MAX_UPLOAD_DIMENSIONS = '4000x4000';

  /**
   * The field's configured maximum dimensions for the stored image.
   *
   * @var string|int
   */
  public string|int $resizeDimensions = 0;

  /**
   * The error message for oversized raster images.
   *
   * @var string
   */
  public string $messageImageTooLarge = 'The image is too large. The maximum dimensions are %dimensions pixels and the image size is %widthx%height pixels. Resize the image before uploading it.';

  /**
   * Constructs the constraint with separate input and stored-image limits.
   */
  #[HasNamedArguments]
  public function __construct(?array $options = NULL, string|int|null $maxDimensions = NULL, string|int|null $minDimensions = NULL, string|int|null $resizeDimensions = NULL, ?array $groups = NULL, mixed $payload = NULL) {
    parent::__construct();
    // Support both legacy option arrays and named constraint arguments.
    $this->maxDimensions = $maxDimensions ?? $options['maxDimensions'] ?? 0;
    $this->minDimensions = $minDimensions ?? $options['minDimensions'] ?? 0;
    $this->resizeDimensions = $resizeDimensions ?? $options['resizeDimensions'] ?? 0;
    if ($groups !== NULL || isset($options['groups'])) {
      $this->groups = $groups ?? $options['groups'];
    }
    $this->payload = $payload ?? $options['payload'] ?? NULL;
  }

}
