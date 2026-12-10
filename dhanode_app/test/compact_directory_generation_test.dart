import 'package:flutter/material.dart';
import 'package:flutter/services.dart';
import 'package:flutter_test/flutter_test.dart';
import '../lib/core/widgets/compact_contact_card.dart';
import '../lib/features/ai_studio/presentation/widgets/generation_placeholder.dart';

void main() {
  setUpAll(() async {
    final font = FontLoader('Nunito')..addFont(rootBundle.load('assets/fonts/Nunito-VariableFont_wght.ttf'));
    await font.load();
    final icons = FontLoader('MaterialIcons')..addFont(rootBundle.load('fonts/MaterialIcons-Regular.otf'));
    await icons.load();
  });

  testWidgets('compact contact cards wrap long details on a narrow screen', (tester) async {
    tester.view.physicalSize = const Size(320, 900);
    tester.view.devicePixelRatio = 1;
    addTearDown(tester.view.resetPhysicalSize);
    addTearDown(tester.view.resetDevicePixelRatio);
    var opened = false;
    await tester.pumpWidget(MaterialApp(theme: ThemeData(fontFamily: 'Nunito'), home: Scaffold(
      body: SingleChildScrollView(child: Padding(padding: const EdgeInsets.all(16), child: Column(children: [
        const CompactDirectoryMetrics(items: [
          ('1,000', 'Total leads', Icons.people_outline, Colors.blue),
          ('21', 'Hot leads', Icons.local_fire_department_outlined, Colors.red),
        ]),
        const SizedBox(height: 10),
        CompactContactCard(name: 'A long customer name that should not overflow',
          subtitle: '+91 9000000000 • Company with a long name', status: 'Qualified lead',
          facts: const ['INR 10,00,000', 'Employee with a long name', 'Follow-up: 12 Sep, 04:30 PM'],
          onTap: () => opened = true,
          actions: [IconButton(tooltip: 'Chat', onPressed: () {}, icon: const Icon(Icons.chat_outlined))]),
        const SizedBox(height: 10),
        CompactContactCard(name: 'Customer profile', subtitle: '+91 9000000001', status: 'Customer',
          facts: const ['3 completed', '₹12,000'], onTap: () {}),
      ]))),
    )));
    await tester.pump();
    expect(tester.takeException(), isNull);
    expect(find.textContaining('feedback'), findsNothing);
    expect(tester.getSize(find.byType(CompactContactCard).last).height, lessThan(140));
    await tester.tap(find.text('A long customer name that should not overflow'));
    expect(opened, isTrue);
    await expectLater(find.byType(Scaffold), matchesGoldenFile('goldens/compact_directory.png'));
  });

  testWidgets('request placeholder distinguishes submitting generating and failure', (tester) async {
    tester.view.physicalSize = const Size(320, 900);
    tester.view.devicePixelRatio = 1;
    addTearDown(tester.view.resetPhysicalSize);
    addTearDown(tester.view.resetDevicePixelRatio);
    var libraryOpened = false;
    await tester.pumpWidget(MaterialApp(theme: ThemeData(fontFamily: 'Nunito'), home: Scaffold(
      body: SingleChildScrollView(child: Padding(padding: const EdgeInsets.all(12), child: Column(children: [
        const GenerationPlaceholder(kind: 'Image', prompt: 'Product promotion', status: 'submitting'),
        const SizedBox(height: 12),
        GenerationPlaceholder(kind: 'Video', prompt: 'Show the product in its original design', modelName: 'APIMart model',
          onOpenLibrary: () => libraryOpened = true),
        const SizedBox(height: 12),
        const GenerationPlaceholder(kind: 'Image', prompt: 'Product image', status: 'failed'),
      ]))),
    )));
    await tester.pump();
    expect(find.text('Submitting Image request…'), findsOneWidget);
    expect(find.text('Generating Video…'), findsOneWidget);
    expect(find.text('Image generation failed'), findsOneWidget);
    expect(find.byType(CircularProgressIndicator), findsNWidgets(2));
    expect(tester.takeException(), isNull);
    await tester.tap(find.text('Open library'));
    expect(libraryOpened, isTrue);
    await expectLater(find.byType(Scaffold), matchesGoldenFile('goldens/generation_placeholders.png'));
  });
}
