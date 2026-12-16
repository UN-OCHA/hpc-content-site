<?php

namespace Drupal\Tests\ncms_ui\Unit\Plugin\Validation\Constraint;

use Drupal\Component\Plugin\Discovery\DiscoveryInterface;
use Drupal\Core\Field\FieldDefinitionInterface;
use Drupal\Core\Field\FieldItemListInterface;
use Drupal\Core\Form\FormState;
use Drupal\Core\Image\ImageFactory;
use Drupal\Core\Image\ImageInterface;
use Drupal\Core\Messenger\MessengerInterface;
use Drupal\Core\Validation\ConstraintFactory;
use Drupal\file\FileInterface;
use Drupal\ncms_ui\Plugin\Validation\Constraint\ImageUploadDimensionsConstraint;
use Drupal\ncms_ui\Plugin\Validation\Constraint\ImageUploadDimensionsConstraintValidator;
use Drupal\Tests\UnitTestCase;
use org\bovigo\vfs\vfsStream;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use Symfony\Component\Validator\Context\ExecutionContextInterface;
use Symfony\Component\Validator\ConstraintViolationInterface;
use Symfony\Component\Validator\ConstraintViolationList;

/**
 * Tests rejecting oversized uploads and safely resizing accepted images.
 */
#[Group('ncms_ui')]
class ImageUploadDimensionsTest extends UnitTestCase {

  /**
   * Tests creating the constraint through Drupal's upload constraint factory.
   */
  public function testConstraintFactory(): void {
    $options = ['maxDimensions' => '4000x4000', 'minDimensions' => '300x300', 'resizeDimensions' => '2800x2800'];
    $discovery = $this->createMock(DiscoveryInterface::class);
    $discovery->method('getDefinition')->willReturn(['class' => ImageUploadDimensionsConstraint::class]);
    $factory = new ConstraintFactory($discovery);
    $constraint = $factory->createInstance('ImageUploadDimensions', $options);
    $this->assertSame('4000x4000', $constraint->maxDimensions);
    $this->assertSame('300x300', $constraint->minDimensions);
    $this->assertSame('2800x2800', $constraint->resizeDimensions);
    $this->assertEquals($constraint, new ImageUploadDimensionsConstraint($options));
  }

  /**
   * Tests dimension boundaries without requiring a square aspect ratio.
   */
  #[DataProvider('dimensionLimits')]
  public function testDimensionLimits(string $maximum, string $minimum, ?string $message_property): void {
    $path = DRUPAL_ROOT . '/core/tests/fixtures/files/image-test.png';
    $original = file_get_contents($path);
    $this->assertSame([40, 20], array_slice(getimagesize($path), 0, 2));
    $file = $this->createMock(FileInterface::class);
    $file->method('getFileUri')->willReturn($path);
    $constraint = new ImageUploadDimensionsConstraint(maxDimensions: $maximum, minDimensions: $minimum);
    $context = $this->createMock(ExecutionContextInterface::class);
    if ($message_property) {
      $context->expects($this->once())->method('addViolation')->with($constraint->$message_property, [
        '%dimensions' => $message_property === 'messageImageTooLarge' ? $maximum : $minimum,
        '%width' => 40,
        '%height' => 20,
      ]);
    }
    else {
      $context->expects($this->never())->method('addViolation');
    }

    $validator = $this->createValidatorWithoutResizing($context);
    $validator->validate($file, $constraint);
    $this->assertSame($original, file_get_contents($path));
  }

  /**
   * Provides inclusive limits for a landscape image of 40 by 20 pixels.
   */
  public static function dimensionLimits(): array {
    return [
      'landscape inside square bounds' => ['40x40', '', NULL],
      'exact maximum' => ['40x20', '', NULL],
      'width too large' => ['39x20', '', 'messageImageTooLarge'],
      'height too large' => ['40x19', '', 'messageImageTooLarge'],
      'width-only maximum' => ['39x', '', 'messageImageTooLarge'],
      'height-only maximum' => ['x19', '', 'messageImageTooLarge'],
      'exact minimum' => ['40x40', '40x20', NULL],
      'width too small' => ['40x40', '41x20', 'messageImageTooSmall'],
      'height too small' => ['40x40', '40x21', 'messageImageTooSmall'],
      'no dimension limits' => ['', '', NULL],
    ];
  }

  /**
   * Tests that supported SVG uploads are not restricted by raster dimensions.
   */
  public function testSvgUpload(): void {
    $root = vfsStream::setup('uploads', NULL, ['image.svg' => '<svg xmlns="http://www.w3.org/2000/svg" width="8000" height="5000"/>']);
    $file = $this->createMock(FileInterface::class);
    $file->method('getFileUri')->willReturn($root->url() . '/image.svg');
    $context = $this->createMock(ExecutionContextInterface::class);
    $context->expects($this->never())->method('addViolation');
    $validator = $this->createValidatorWithoutResizing($context);
    $validator->validate($file, new ImageUploadDimensionsConstraint(maxDimensions: '4000x4000'));
  }

  /**
   * Tests replacing the resizing validator while retaining the file size cap.
   */
  public function testUploadWidgetValidators(): void {
    require_once DRUPAL_ROOT . '/modules/custom/ncms_ui/ncms_ui.module';

    $definition = $this->createMock(FieldDefinitionInterface::class);
    $definition->method('getType')->willReturn('image');
    $items = $this->createMock(FieldItemListInterface::class);
    $items->method('getFieldDefinition')->willReturn($definition);
    $limits = ['maxDimensions' => '2800x2800', 'minDimensions' => '300x300'];
    $element = [
      '#upload_validators' => [
        'FileSizeLimit' => ['fileLimit' => 5 * 1024 * 1024],
        'FileImageDimensions' => $limits,
      ],
    ];

    ncms_ui_field_widget_single_element_form_alter($element, new FormState(), ['items' => $items]);

    $this->assertArrayNotHasKey('FileImageDimensions', $element['#upload_validators']);
    $this->assertSame([
      'maxDimensions' => '4000x4000',
      'minDimensions' => '300x300',
      'resizeDimensions' => '2800x2800',
    ], $element['#upload_validators']['ImageUploadDimensions']);
    $this->assertSame(5 * 1024 * 1024, $element['#upload_validators']['FileSizeLimit']['fileLimit']);
  }

  /**
   * Tests that size or extension errors prevent any image processing.
   */
  public function testEarlierValidationFailure(): void {
    $file = $this->createMock(FileInterface::class);
    $file->expects($this->never())->method('getFileUri');
    $context = $this->createMock(ExecutionContextInterface::class);
    $context->method('getViolations')->willReturn(new ConstraintViolationList([$this->createMock(ConstraintViolationInterface::class)]));
    $context->expects($this->never())->method('addViolation');
    $this->createValidatorWithoutResizing($context)->validate($file, new ImageUploadDimensionsConstraint(maxDimensions: '4000x4000'));
  }

  /**
   * Tests reporting success only when both scaling and saving succeed.
   */
  #[DataProvider('resizeResults')]
  public function testResizing(bool $scale_succeeds, bool $save_succeeds): void {
    $success = $scale_succeeds && $save_succeeds;
    $path = DRUPAL_ROOT . '/core/tests/fixtures/files/image-test.png';
    $file = $this->createMock(FileInterface::class);
    $file->method('getFileUri')->willReturn($path);
    $file->expects($success ? $this->once() : $this->never())->method('setSize')->with(123);
    $image = $this->createMock(ImageInterface::class);
    $image->method('isValid')->willReturn(TRUE);
    $image->expects($this->once())->method('scale')->with('20', '20')->willReturn($scale_succeeds);
    $image->expects($scale_succeeds ? $this->once() : $this->never())->method('save')->willReturn($save_succeeds);
    $image->method('getWidth')->willReturn(20);
    $image->method('getHeight')->willReturn(10);
    $image->method('getFileSize')->willReturn(123);
    $factory = $this->createMock(ImageFactory::class);
    $factory->expects($this->once())->method('get')->with($path)->willReturn($image);
    $messenger = $this->createMock(MessengerInterface::class);
    $messenger->expects($success ? $this->once() : $this->never())->method('addStatus');
    $constraint = new ImageUploadDimensionsConstraint(maxDimensions: '40x40');
    $constraint->resizeDimensions = '20x20';
    $context = $this->createMock(ExecutionContextInterface::class);
    $context->method('getViolations')->willReturn(new ConstraintViolationList());
    if ($success) {
      $context->expects($this->never())->method('addViolation');
    }
    else {
      $context->expects($this->once())->method('addViolation')->with($constraint->messageResizeFailed);
    }
    $validator = new ImageUploadDimensionsConstraintValidator($factory, $messenger);
    $validator->setStringTranslation($this->getStringTranslationStub());
    $validator->initialize($context);
    $validator->validate($file, $constraint);
  }

  /**
   * Provides image toolkit outcomes, including deferred save failures.
   */
  public static function resizeResults(): array {
    return [
      'resize succeeds' => [TRUE, TRUE],
      'scaling fails' => [FALSE, FALSE],
      'saving fails after scaling succeeds' => [TRUE, FALSE],
    ];
  }

  /**
   * Creates a validator whose image toolkit must not be used.
   */
  private function createValidatorWithoutResizing(ExecutionContextInterface $context): ImageUploadDimensionsConstraintValidator {
    $factory = $this->createMock(ImageFactory::class);
    $factory->expects($this->never())->method('get');
    $messenger = $this->createMock(MessengerInterface::class);
    $messenger->expects($this->never())->method('addStatus');
    $validator = new ImageUploadDimensionsConstraintValidator($factory, $messenger);
    $validator->initialize($context);
    return $validator;
  }

}
