import 'package:flutter/material.dart';
import 'package:flutter/services.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:dhanode_app/features/ai_studio/presentation/screens/generated_images_screen.dart';

void main() {
  TestWidgetsFlutterBinding.ensureInitialized();
  const downloads = MethodChannel('com.dhanode.ai/downloads');

  setUp(() {
    TestDefaultBinaryMessengerBinding.instance.defaultBinaryMessenger
        .setMockMethodCallHandler(downloads, (call) async => true);
  });

  tearDown(() {
    TestDefaultBinaryMessengerBinding.instance.defaultBinaryMessenger
        .setMockMethodCallHandler(downloads, null);
  });

  testWidgets('Only arrows change images; pinch and drag stay on current image',
      (tester) async {
    await tester.pumpWidget(MaterialApp(
      home: GeneratedImagePreviewScreen(assets: [
        {'image_url': 'https://example.invalid/one.png', 'title': 'First'},
        {'image_url': 'https://example.invalid/two.png', 'title': 'Second'},
      ]),
    ));
    final pageView = tester.widget<PageView>(find.byType(PageView));
    expect(pageView.physics, isA<NeverScrollableScrollPhysics>());
    expect(find.byTooltip('Previous image'), findsNothing);
    expect(
        find.descendant(
            of: find.byType(AppBar), matching: find.byTooltip('Next image')),
        findsNothing);
    expect(
        tester.getCenter(find.byTooltip('Next image')).dy,
        closeTo(tester.getCenter(find.byKey(const ValueKey('image-zoom-0'))).dy,
            1));
    final viewer = find.byKey(const ValueKey('image-zoom-0'));
    final center = tester.getCenter(viewer);
    final first =
        await tester.startGesture(center - const Offset(35, 0), pointer: 1);
    final second =
        await tester.startGesture(center + const Offset(35, 0), pointer: 2);
    await tester.pump();
    await first.moveTo(center - const Offset(100, 30));
    await second.moveTo(center + const Offset(100, 30));
    await tester.pump();
    await first.up();
    await second.up();
    await tester.drag(viewer, const Offset(-250, 80));
    await tester.pump();
    expect(find.text('Image 1 of 2'), findsOneWidget);
    await tester.tap(find.byTooltip('Next image'));
    await tester.pump();
    expect(find.text('Image 2 of 2'), findsOneWidget);
    expect(find.byTooltip('Next image'), findsNothing);
    await tester.tap(find.byTooltip('Previous image'));
    await tester.pump();
    expect(find.text('Image 1 of 2'), findsOneWidget);
    await tester.pumpWidget(const SizedBox());
  });

  testWidgets('Download feedback is visible inside the image preview',
      (tester) async {
    await tester.pumpWidget(MaterialApp(
      home: GeneratedImagePreviewScreen(assets: [
        {
          'image_url': 'https://example.invalid/one.png',
          'title': 'First',
          'public_id': 'first',
          'mime_type': 'image/png',
        },
      ]),
    ));

    await tester.tap(find.byTooltip('Download image'));
    await tester.pump();

    expect(
        find.byKey(const ValueKey('image-preview-feedback')), findsOneWidget);
    expect(
      find.text('Image download started. Check your Downloads folder.'),
      findsOneWidget,
    );

    await tester.pump(const Duration(seconds: 5));
  });
}
