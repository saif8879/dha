import 'dart:io';

import 'package:flutter_test/flutter_test.dart';

void main() {
  test('product catalog supports image selection, multipart save and removal',
      () {
    final screen = File(
      'lib/features/ai_studio/presentation/screens/dynamic_catalog_qa_screens.dart',
    ).readAsStringSync();
    final repository = File(
      'lib/features/ai_studio/data/catalog_qa_repository.dart',
    ).readAsStringSync();

    expect(screen, contains('ImagePicker()'));
    expect(screen, contains('.pickImage('));
    expect(screen, contains("source: ImageSource.gallery"));
    expect(screen, contains("'Add product image'"));
    expect(screen, contains("item['image_url']"));
    expect(repository, contains("form.files.add(MapEntry("));
    expect(repository, contains("'image'"));
    expect(repository, contains("'remove_image'"));
    expect(repository, contains("const MapEntry('_method', 'PUT')"));
  });
}
