import 'dart:io';
import 'package:dio/dio.dart';
import 'package:flutter/material.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:image_picker/image_picker.dart';
import 'package:dhanode_app/core/network/api_client.dart';
import 'package:dhanode_app/features/support/presentation/screens/create_support_ticket_screen.dart';

void main() {
  testWidgets('blank ticket form supports Other and has no static badge',
      (tester) async {
    tester.view.physicalSize = const Size(390, 1000);
    tester.view.devicePixelRatio = 1;
    addTearDown(tester.view.resetPhysicalSize);
    addTearDown(tester.view.resetDevicePixelRatio);
    await tester
        .pumpWidget(const MaterialApp(home: CreateSupportTicketScreen()));
    expect(find.text('103 / 200'), findsNothing);
    expect(find.text('WhatsApp messages not syncing'), findsNothing);
    expect(find.text('Add a subject'), findsOneWidget);
    final description = tester.widget<TextFormField>(
        find.byKey(const ValueKey('ticket-description')));
    expect(description.controller!.text, isEmpty);
    final editable = tester.widget<EditableText>(find.descendant(
        of: find.byKey(const ValueKey('ticket-description')),
        matching: find.byType(EditableText)));
    expect(editable.style.color, Colors.black);
    await tester.tap(find.byType(DropdownButtonFormField<String>));
    await tester.pumpAndSettle();
    await tester.tap(find.text('Other').last);
    await tester.pumpAndSettle();
    expect(find.text('Other'), findsOneWidget);
    await tester.ensureVisible(find.text('Submit Ticket'));
    await tester.tap(find.text('Submit Ticket'));
    await tester.pumpAndSettle();
    expect(find.text('Add a subject.'), findsOneWidget);
    expect(find.text('Describe the issue.'), findsOneWidget);
    expect(tester.takeException(), isNull);
    await tester.pumpWidget(const SizedBox());
  });

  testWidgets('five screenshots and video submit with real multipart request',
      (tester) async {
    final folder = Directory.systemTemp.createTempSync('dhanode-ticket-test-');
    addTearDown(() async {
      PaintingBinding.instance.imageCache.clear();
      PaintingBinding.instance.imageCache.clearLiveImages();
      for (var attempt = 0; attempt < 10; attempt++) {
        try {
          await folder.delete(recursive: true);
          return;
        } on FileSystemException {
          if (attempt == 9) rethrow;
          await Future<void>.delayed(const Duration(milliseconds: 100));
        }
      }
    });
    final images = [
      'assets/images/dhanode_logo.png',
      'assets/images/video_models/xai.png',
      'assets/images/video_models/minimax_hailuo.png',
      'assets/images/video_models/kling.png',
      // Same bytes through a distinct fixture path; no source asset is modified.
      'assets/images/../images/dhanode_logo.png',
    ].map((path) => XFile(File(path).absolute.path)).toList();
    final clip = File('${folder.path}${Platform.pathSeparator}recording.mp4');
    clip.writeAsBytesSync([0, 0, 0, 24]);
    FormData? posted;
    ApiClient().rawDio.interceptors.clear();
    ApiClient().rawDio.interceptors.add(InterceptorsWrapper(onRequest: (r, h) {
      posted = r.data as FormData;
      expect(r.path, '/support-tickets');
      expect(r.headers['Idempotency-Key'], isNotEmpty);
      h.resolve(Response(requestOptions: r, statusCode: 201, data: {
        'success': true,
        'data': {
          'public_id': 'ticket',
          'ticket_number': 'SUP-REAL-TICKET',
          'subject': 'My issue',
          'description': 'Issue details',
          'attachments': List.generate(6, (i) => {'id': i}),
        }
      }));
    }));
    tester.view.physicalSize = const Size(390, 1000);
    tester.view.devicePixelRatio = 1;
    addTearDown(tester.view.resetPhysicalSize);
    addTearDown(tester.view.resetDevicePixelRatio);
    await tester.pumpWidget(MaterialApp(
        home: CreateSupportTicketScreen(
      pickScreenshots: () async => images,
      pickVideo: () async => XFile(clip.path, name: 'recording.mp4', length: 4),
    )));
    await tester.enterText(
        find.byKey(const ValueKey('ticket-subject')), 'My issue');
    await tester.enterText(
        find.byKey(const ValueKey('ticket-description')), 'Issue details');
    await tester.ensureVisible(find.text('Screenshots (0/5)'));
    await tester.runAsync(() async {
      await tester.tap(find.text('Screenshots (0/5)'));
      await Future<void>.delayed(const Duration(milliseconds: 150));
    });
    await tester.pumpAndSettle();
    expect(find.text('Screenshots (5/5)'), findsOneWidget);
    expect(
        tester
            .widget<TextFormField>(find.byKey(const ValueKey('ticket-subject')))
            .controller!
            .text,
        'My issue');
    await tester.ensureVisible(find.text('Add video'));
    await tester.runAsync(() async {
      await tester.tap(find.text('Add video'));
      await Future<void>.delayed(const Duration(milliseconds: 150));
    });
    await tester.pumpAndSettle();
    expect(find.text('Change video'), findsOneWidget,
        reason: find
            .byKey(const ValueKey('ticket-error'))
            .evaluate()
            .map((e) => (e.widget as Text).data)
            .join(', '));
    expect(tester.takeException(), isNull);
    await tester.ensureVisible(find.text('Submit Ticket'));
    await tester.runAsync(() async {
      await tester.tap(find.text('Submit Ticket'));
      await Future<void>.delayed(const Duration(milliseconds: 200));
    });
    await tester.pumpAndSettle();
    expect(posted!.files.length, 6);
    expect(
        posted!.files.every((entry) => entry.key == 'attachments[]'), isTrue);
    expect(Map.fromEntries(posted!.fields)['subject'], 'My issue');
    expect(find.text('Ticket submitted'), findsOneWidget);
    expect(find.text('SUP-REAL-TICKET'), findsOneWidget);
    expect(tester.takeException(), isNull);
    await tester.pumpWidget(const SizedBox());
    await tester.runAsync(() async {
      if (!posted!.isFinalized) await posted!.finalize().drain<void>();
    });
  });
}
