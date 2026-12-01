<?php

namespace Drupal\ncms_ui\Plugin\Validation\Constraint;

use Drupal\Core\DependencyInjection\ContainerInjectionInterface;
use Drupal\Core\Image\ImageFactory;
use Drupal\Core\Messenger\MessengerInterface;
use Drupal\Core\StringTranslation\StringTranslationTrait;
use Drupal\file\Plugin\Validation\Constraint\BaseFileConstraintValidator;
use Symfony\Component\DependencyInjection\ContainerInterface;
use Symfony\Component\Validator\Constraint;
use Symfony\Component\Validator\Exception\UnexpectedTypeException;

/**
 * Checks raster headers before resizing images that satisfy the input limits.
 */
class ImageUploadDimensionsConstraintValidator extends BaseFileConstraintValidator implements ContainerInjectionInterface {

  use StringTranslationTrait;

  /**
   * Constructs the validator.
   */
  public function __construct(protected ImageFactory $imageFactory, protected MessengerInterface $messenger) {}

  /**
   * {@inheritdoc}
   */
  public static function create(ContainerInterface $container): static {
    return new static($container->get('image.factory'), $container->get('messenger'));
  }

  /**
   * {@inheritdoc}
   */
  public function validate(mixed $value, Constraint $constraint): void {
    $file = $this->assertValueIsFile($value);
    if (!$constraint instanceof ImageUploadDimensionsConstraint) {
      throw new UnexpectedTypeException($constraint, ImageUploadDimensionsConstraint::class);
    }

    // Upload validators do not short-circuit. Do not decode a file already
    // rejected by the size, extension, or another preceding upload validator.
    if (count($this->context->getViolations())) {
      return;
    }

    // Read raster headers without allocating a pixel cache. SVG uploads remain
    // supported by SVG Image and do not have raster dimensions to validate.
    $dimensions = @getimagesize($file->getFileUri());
    if ($dimensions === FALSE) {
      return;
    }
    [$width, $height] = $dimensions;
    if ($constraint->maxDimensions) {
      [$max_width, $max_height] = explode('x', $constraint->maxDimensions);
      if ((!empty($max_width) && $width > $max_width) || (!empty($max_height) && $height > $max_height)) {
        $this->context->addViolation($constraint->messageImageTooLarge, [
          '%dimensions' => $constraint->maxDimensions,
          '%width' => $width,
          '%height' => $height,
        ]);
        return;
      }
    }
    if ($constraint->minDimensions) {
      [$min_width, $min_height] = explode('x', $constraint->minDimensions);
      if ((!empty($min_width) && $width < $min_width) || (!empty($min_height) && $height < $min_height)) {
        $this->context->addViolation($constraint->messageImageTooSmall, [
          '%dimensions' => $constraint->minDimensions,
          '%width' => $width,
          '%height' => $height,
        ]);
        return;
      }
    }

    if (!$constraint->resizeDimensions) {
      return;
    }
    [$resize_width, $resize_height] = explode('x', $constraint->resizeDimensions);
    if ((empty($resize_width) || $width <= $resize_width) && (empty($resize_height) || $height <= $resize_height)) {
      return;
    }

    $image = $this->imageFactory->get($file->getFileUri());
    if (!$image->isValid() || !$image->scale($resize_width ?: NULL, $resize_height ?: NULL)) {
      $this->context->addViolation($constraint->messageResizeFailed);
      return;
    }
    if ($constraint->minDimensions && ((!empty($min_width) && $image->getWidth() < $min_width) || (!empty($min_height) && $image->getHeight() < $min_height))) {
      $this->context->addViolation($constraint->messageResizedImageTooSmall, [
        '%dimensions' => $constraint->minDimensions,
        '%width' => $image->getWidth(),
        '%height' => $image->getHeight(),
      ]);
      return;
    }
    // Scaling can succeed while saving fails, for example when ImageMagick's
    // pixel cache is exhausted. Never accept the unchanged original as resized.
    if (!$image->save()) {
      $this->context->addViolation($constraint->messageResizeFailed);
      return;
    }

    $file->setSize($image->getFileSize());
    $this->messenger->addStatus($this->t('The image was resized to fit within the maximum allowed dimensions of %dimensions pixels. The new dimensions of the resized image are %new_widthx%new_height pixels.', [
      '%dimensions' => $constraint->resizeDimensions,
      '%new_width' => $image->getWidth(),
      '%new_height' => $image->getHeight(),
    ]));
  }

}
